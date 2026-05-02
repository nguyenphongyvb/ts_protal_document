<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;


use App\Http\Requests\Auth\ForgotPasswordRequest;

use App\Models\User;
use App\Models\UserReminderModel;
use App\Services\SubmitForm\SubmitFormManagementService;
use Mail;
use Validator;

class ForgotPasswordController extends Controller
{
    private SubmitFormManagementService $SubmitFormService;
    function __construct(){
        $this->maxAttempts = 2000;
        $this->decayMinutes = 10;
        $this->database = 'users';

        //css and js
        $this->static = array();
        $this->static['css'] = array();
        $this->static['css'][] = '/assets/common/css/bootstrap5/bootstrap.min.css';
        $this->static['css'][] = '/assets/auth/css/auth.css';

        $this->static['js'] = array();
        $this->static['js'][] = '/assets/common/js/bootstrap5/bootstrap.min.js';
        $this->static['js'][] = 'https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js';
        $this->static['js'][] = '/assets/common/js/general.js';
        $this->SubmitFormService = new SubmitFormManagementService();
    }

    public function username(){
        return 'email';
    }
    public function index(Request $request){
        if(Auth::check())
            return redirect()->route('admin.deskboard');

        $pageInfo = array();
        $pageInfo['header'] = 'Quên mật khẩu';

        return view('auth.pages.forgotpassword',[
            'static' => $this->static,
        ]);
    }
    public function forgotSubmit(Request $request){
        $this->SubmitFormService->addSubmitForm($request->ip());
        $responseData["isActiveCaptcha"] = $this->SubmitFormService->isActiveCaptcha($request->ip());

        $validRequest = new ForgotPasswordRequest;

        $validData = Validator::make($request->all(),$validRequest->rules(),$validRequest->messages());
        if(!$validData->passes()){
            $responseData['errors'] = $validData->errors();
            return response()->json($responseData);
        }

        //check website email
        $user = User::select('id','source','first_name','last_name','email')->where('email',$request->forgot_email)->first();

        if($user->source != "website"){
            $responseData["fail"]["messages"] = "Email đã đăng ký thông qua ".ucfirst($user->source).".";
            return response()->json($responseData);
        }

        //check reminder state
        $reminder = UserReminderModel::where('user_id',$user->id)->where('completed',0)->first();
        if(!$reminder){
            $reminder = new UserReminderModel;
            $reminder->user_id = $user->id;
            $reminder->code = Str::random(64);
            $reminder->completed = 0;
            $reminder->save();
        }
        else{
            $reminder->code = Str::random(64);
            $reminder->save();
        }

        //send mail

        $to_title = __('myauth.FORGOTPASSWORD_EMAIL_SUBJECT');
        $to_mail = $user->email;
        $to_name = $user->first_name. ' ' .$user->last_name;

        $data = array('user' =>  $user, 'code' => $reminder->code);


        Mail::send('auth.components.mails.resetpassword', $data, function($message) use ($to_mail,$to_title,$to_name){
            $message->to($to_mail, $to_name)
                    ->subject($to_title);
        });

        $responseData["success"]["messages"] = "Một thư đã gởi đến ".$user->email.", vui lòng kiểm tra để tiến hành đổi mật khẩu.";

        return response()->json($responseData);

    }
}

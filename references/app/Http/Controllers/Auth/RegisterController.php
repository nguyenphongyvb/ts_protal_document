<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;


use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ActiveAccountRequest;

use App\Http\Requests\Auth\EditInfoRequest;
use App\Http\Requests\Auth\ChangePasswordRequest;

use App\Models\User;
use App\Models\UserActivationModel;

use Mail;
use Validator;
use App\Http\Controllers\Admin\General\AdminContentManeger;
use App\Services\SubmitForm\SubmitFormManagementService;

class RegisterController extends AdminContentManeger
{
    public array $imagesDir;
    public array $static;
    public string  $dataTable;
    private SubmitFormManagementService $SubmitFormService;

    function __construct(){
        $this->SubmitFormService = new SubmitFormManagementService();

        $this->dataTable = 'users';

        //css and js
        $this->static = array();
        $this->static['css'] = array();
        $this->static['css'][] = '/assets/common/css/bootstrap5/bootstrap.min.css';
        $this->static['css'][] = '/assets/auth/css/auth.css';

        $this->static['js'] = array();
        $this->static['js'][] = '/assets/common/js/bootstrap5/bootstrap.min.js';
        $this->static['js'][] = 'https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js';
        $this->static['js'][] = '/assets/common/js/general.js';

        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/user';
        $this->imagesDir['standard'] = 'upload/images/user/standard';
        $this->imagesDir['thumb'] = 'upload/images/user/thumb';
    }

    public function username(){
        return 'email';
    }
    public function index(Request $request){
        if(Auth::check())
            return redirect()->route('admin.deskboard');

        $pageInfo = array();
        $pageInfo['header'] = 'Đăng ký';

        return view('auth.pages.register',[
            'static' => $this->static,
        ]);
    }
    public function registerSubmit(Request $request){
        $this->SubmitFormService->addSubmitForm($request->ip());
        $responseData["isActiveCaptcha"] = $this->SubmitFormService->isActiveCaptcha($request->ip());

        $validRequest = new RegisterRequest;

        $validData = Validator::make($request->all(),$validRequest->rules(),$validRequest->messages());
        if(!$validData->passes()){
            $responseData['errors'] = $validData->errors();
            return response()->json($responseData);
        }

        //check website email
        $userCheck = User::select('id','source','email')
                    ->where('email',$request->register_email)
                    ->first();
        if($userCheck){
            $responseData["fail"]["messages"] = "Email đã đăng ký thông qua ".ucfirst($userCheck->source).".";
            return response()->json($responseData);
        }

        //create User
        $user = new User;
        $user->first_name = $request->register_first_name;
        $user->last_name = $request->register_last_name;
        $user->email = $request->register_email;
        $user->phone = $request->register_phone;
        $user->password = Hash::make($request->register_password);
        $user->actived = 1;
        $user->source = 'website';
        $user->save();


        //save unactive table
        $unactive = UserActivationModel::where('user_id',$user->id)->where('completed',0)->first();

        //check unactive state
        if(!$unactive){
            $unactive = new UserActivationModel;
            $unactive->user_id = $user->id;
            $unactive->code = Str::random(64);
            $unactive->completed = 1;
            $unactive->save();
        }
        else{
            $unactive->code = Str::random(64);
            $unactive->save();
        }
        if(!$user->actived){
            //send mail
            $to_title = __('myauth.VERIFY_ACCOUNT_EMAIL_SUBJECT');
            $to_mail = $user->email;
            $to_name = $user->first_name. ' ' .$user->last_name;

            $data = array('user' =>  $user, 'code' => $unactive->code);

            Mail::send('auth.components.mails.verifyaccount', $data, function($message) use ($to_mail,$to_title,$to_name){
                $message->to($to_mail, $to_name)
                        ->subject($to_title);
            });

            Auth::attempt(['email' => $user->email, 'password' => $request->register_password, 'source'=> $user->source],false);

            $responseData["success"]["messages"] = "Một thư đã gởi đến ".$user->email.", vui lòng kiểm tra để kích hoạt tài khoản của bạn.";
            $responseData["success"]["redirect"] = route('auth.register.unactive');
            return response()->json($responseData);
        } else{
            //send mail
            $to_title = __('myauth.ACTIVE_ACCOUNT_EMAIL_SUBJECT');
            $to_mail = $user->email;
            $to_name = $user->first_name. ' ' .$user->last_name;

            $data = array('user' =>  $user, 'code' => $unactive->code);

            Mail::send('auth.components.mails.activedaccount', $data, function($message) use ($to_mail,$to_title,$to_name){
                $message->to($to_mail, $to_name)
                        ->subject($to_title);
            });

            Auth::attempt(['email' => $user->email, 'password' => $request->register_password, 'source'=> $user->source],false);

            $responseData["success"]["messages"] = "Đăng ký thành công";
            $responseData["success"]["redirect"] = null;
            return response()->json($responseData);
        }
    }

    public function unactiveUser(Request $request){
        if(!Auth::check())
            return redirect()->route('auth.login.index');

        if(Auth::user()->actived)
            return redirect()->route('admin.deskboard');

        $pageInfo = array();
        $pageInfo['header'] = 'Kích Hoạt Tài Khoản';

        return view('auth.pages.unactive',[
            'static' => $this->static,
            'email' => Auth::user()->email,
        ]);
    }
    public function resendMail(Request $request){
        $this->SubmitFormService->addSubmitForm($request->ip());
        $responseData["isActiveCaptcha"] = $this->SubmitFormService->isActiveCaptcha($request->ip());

        $validRequest = new ActiveAccountRequest;

        $validData = Validator::make($request->all(),$validRequest->rules(),$validRequest->messages());
        if(!$validData->passes()){
            $responseData['errors'] = $validData->errors();
            return response()->json($responseData);
        }

        if(!auth::check()){
            $responseData["fail"]["messages"] = "Tài khoản chưa được đăng nhập.";
            $responseData["fail"]["redirect"] = route('auth.login.index');
            return response()->json($responseData);
        }

        $user = auth::user();

        if($user->actived){
            $responseData["fail"]["messages"] = "Tài khoản đã được kích hoạt.";
            $responseData["fail"]["redirect"] = route('auth.login.index');
            return response()->json($responseData);
        }

        //save unactive table
        $unactive = UserActivationModel::where('user_id',$user->id)->where('completed',0)->first();

        //check unactive state
        if(!$unactive){
            $unactive = new UserActivationModel;
            $unactive->user_id = $user->id;
            $unactive->code = Str::random(64);
            $unactive->completed = 0;
            $unactive->save();
        }
        else{
            $unactive->code = Str::random(64);
            $unactive->save();
        }

        //send mail
        $to_title = __('myauth.VERIFY_ACCOUNT_EMAIL_SUBJECT');
        $to_mail = $user->email;
        $to_name = $user->first_name. ' ' .$user->last_name;

        $data = array('user' =>  $user, 'code' => $unactive->code);

        Mail::send('auth.components.mails.verifyaccount', $data, function($message) use ($to_mail,$to_title,$to_name){
            $message->to($to_mail, $to_name)
                    ->subject($to_title);
        });

        Auth::attempt(['email' => $user->email, 'password' => $request->register_password, 'source'=> $user->source],false);

        $responseData["success"]["messages"] = "Một thư đã gởi đến ".$user->email.", vui lòng kiểm tra để kích hoạt tài khoản của bạn.";
        $responseData["success"]["redirect"] = route('auth.register.unactive');
        return response()->json($responseData);
    }
    function checkActive(Request $request){
        if(!auth::check()){
            $responseData["state"] = 'error';
            $responseData["messages"] ="Tài khoản chưa đăng nhập";
            $responseData["redirect"] = route('auth.login.index');
            return response()->json($responseData);
        }
        $user = auth::user();
        if($user->actived){
            $responseData["state"] = 'actived';
            $responseData["messages"] ="Tài khoản đã được kích hoạt";
            return response()->json($responseData);
        }
        else{
            $responseData["state"] = 'unactived';
            $responseData["messages"] ="Tài khoản chưa kích hoạt";
            return response()->json($responseData);
        }
    }

    function editInfoSubmit(Request $request){
        $validRequest = new EditInfoRequest;

        $validData = Validator::make($request->all(),$validRequest->rules(),$validRequest->messages());
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $userId = (int) $request->change_info_id;
        $user = User::find($userId);

        if($request->change_info_no_photo){
            $this->checkAndDeleteImage($userId);
            $user->image = null;
        }
        if(isset($request->change_info_image)){
            $user->image = $this->uploadImage($request->change_info_image, $this->imagesDir['original']);
            $this->uploadThumb($user->image,$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
            $this->uploadThumb($user->image,$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
        }

        if(Auth::id() !== $userId || !$user){
            $responseData["fail"]["messages"] = "người dùng không khớp";
            return response()->json($responseData);
        }

        $user->first_name = $request->change_info_first_name;
        $user->last_name = $request->change_info_last_name;
        $user->phone = $request->change_info_phone;
        $user->occupation = $request->change_info_occupation;
        $user->company = $request->change_info_company;
        $user->save();

        $responseData["success"]["messages"] = "thông tin thay đổi thành công.";
        $responseData["info"] = [
            'change_info_first_name' => $user->first_name,
            'change_info_last_name' => $user->last_name,
            'change_info_phone' => $user->phone,
            'change_info_occupation' => $user->occupation,
            'change_info_company' => $user->company
        ];
        return response()->json($responseData);

    }

    function changePasswordSubmit(Request $request){
        $validRequest = new ChangePasswordRequest;

        $validData = Validator::make($request->all(),$validRequest->rules(),$validRequest->messages());
        if(!$validData->passes()){
            return response()->json(['errors' => $validData->errors()]);
        }

        $userId = (int) $request->change_pass_id;
        $user = User::find($userId);

        if(Auth::id() !== $userId || !$user){
            $responseData["fail"]["messages"] = "người dùng không khớp";
            return response()->json($responseData);
        }

        $isMapOldPassword = Hash::check($request->change_pass_password_old, $user->password);

        if(!$isMapOldPassword){
            $responseData["fail"]["messages"] = "Mật khẩu cũ không đúng.";
            return response()->json($responseData);
        }

        $user->password = Hash::make($request->change_pass_password);
        $user->save();

        $responseData["success"]["messages"] = "mật khẩu thay đổi thành công.";
        return response()->json($responseData);

    }

}

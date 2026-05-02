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
use Illuminate\Foundation\Auth\ThrottlesLogins;


use App\Http\Requests\Auth\ResetPasswordRequest;

use App\Models\User;
use App\Models\UserReminderModel;
use App\Models\UserPasswordResetModel;

use Validator;

class ResetPasswordController extends Controller
{
    function __construct(){
        $this->maxAttempts = 200;
        $this->decayMinutes = 10;
        $this->validTime = 60*60*24;
        //css and js
        $this->static = array();
        $this->static['css'] = array();
        $this->static['css'][] = '/assets/common/css/bootstrap5/bootstrap.min.css';
        $this->static['css'][] = '/assets/auth/css/auth.css';

        $this->static['js'] = array();
        $this->static['js'][] = '/assets/common/js/bootstrap5/bootstrap.min.js';
        $this->static['js'][] = 'https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js';
        $this->static['js'][] = '/assets/common/js/general.js';

    }
    use ThrottlesLogins;

    public function username(){
        return 'email';
    }
    public function index(Request $request,$email,$code){

        //number attempts valid in this turn
        $restAttempts = $this->limiter()->retriesLeft(
                            $this->throttleKey($request)
                            ,$this->maxAttempts);

        if($this->hasTooManyLoginAttempts($request)){
            //Fire the lockout event.
            $this->fireLockoutEvent($request);

            $locktime = $this->limiter()->availableIn($this->throttleKey($request));
            $responseData['state'] = 'fail';
            $responseData['messages'][] = 'Bạn đã đăng nhập quá nhiều lần.';
            $responseData['messages'][] = 'Tài khoản sẽ bị khóa trong '.$locktime.'s.';

            return view('auth.pages.resetpassword',[
                'responseData' => $responseData,
                'static' => $this->static,
            ]);
        }

        $user = User::select('id')
                    ->where('email',$email)
                    ->where('source','website')
                    ->first();

        //user does not exist
        if(!$user){
            $this->incrementLoginAttempts($request);
            $responseData['state'] = 'fail';
            // $responseData['messages'][] = 'Tài khoản không tồn tại.';
            $responseData['messages'][] = 'Xác thực thay đổi mật khẩu không phù hợp.';
            $responseData['messages'][] = 'Bạn còn '.$restAttempts.' lần thử.';

            return view('auth.pages.resetpassword',[
                'responseData' => $responseData,
                'static' => $this->static,
            ]);
        }

        //check valid link
        $reminder = UserReminderModel::where('user_id',$user->id)
                                        ->where('code',$code)
                                        ->where('completed',0)
                                        ->first();

        //reminder does not exist
        if(!$reminder){
            $this->incrementLoginAttempts($request);
            $responseData['state'] = 'fail';
            $responseData['messages'][] = 'Xác thực thay đổi mật khẩu không phù hợp.';
            $responseData['messages'][] = 'Bạn còn '.$restAttempts.' lần thử.';

            return view('auth.pages.resetpassword',[
                'responseData' => $responseData,
                'static' => $this->static,
            ]);
        }

        //expire
        $validTime = $this->validTime;
        $startTime = strtotime($reminder->updated_at);
        $expiryTime = $startTime + $validTime;
        $curentTime = time();

        $valid = ($expiryTime - $curentTime > 0) ? true :false;
        if(!$valid){
            $this->incrementLoginAttempts($request);
            $responseData['state'] = 'fail';
            $responseData['messages'][] = 'Xác thực đã hết hạn vui lòng thử lại.';
            $responseData['messages'][] = 'Bạn còn '.$restAttempts.' lần thử.';

            return view('auth.pages.resetpassword',[
                'responseData' => $responseData,
                'static' => $this->static,
            ]);
        }

        $reminder->completed = 1;
        $reminder->completed_at = date('Y-m-d H:i:s');
        $reminder->save();

        //create valid token
        $resetPasswordUser = new UserPasswordResetModel;
        $resetPasswordUser->email = $email;
        $resetPasswordUser->code = Str::random(64);
        $resetPasswordUser->completed = 0;
        $resetPasswordUser->save();

        $this->clearLoginAttempts($request);

        $responseData['state'] = 'success';
        $responseData['messages'][] = 'Tài khoản có thể đổi mật khẩu.';
        return view('auth.pages.resetpassword',[
            'responseData' => $responseData,
            'static' => $this->static,
            'code' => $resetPasswordUser->code,
        ]);
    }
    public function deleteBlock(Request $request,$email,$code){

        if($this->hasTooManyLoginAttempts($request)){
            //Fire the lockout event.
            $this->fireLockoutEvent($request);
            return redirect()->route('auth.login.index');

        }

        $user = User::select('id')
                    ->where('email',$email)
                    ->where('source','website')
                    ->first();

        //user does not exist
        if(!$user){
            $this->incrementLoginAttempts($request);
            return redirect()->route('auth.login.index');
        }

        //check valid link
        $reminder = UserReminderModel::where('user_id',$user->id)
                                        ->where('code',$code)
                                        ->where('completed',0)
                                        ->first();

        //reminder does not exist
        if(!$reminder){
            $this->incrementLoginAttempts($request);
            return redirect()->route('auth.login.index');
        }

        //expire
        $validTime = $this->validTime;
        $startTime = strtotime($reminder->updated_at);
        $expiryTime = $startTime + $validTime;
        $curentTime = time();

        $valid = ($expiryTime - $curentTime > 0) ? true :false;
        if(!$valid){
            $this->incrementLoginAttempts($request);
            return redirect()->route('auth.login.index');
        }

        $reminder->completed = 1;
        $reminder->completed_at = date('Y-m-d H:i:s');
        $reminder->save();

        //delete User
        $user->delete();

        $this->clearLoginAttempts($request);

        $responseData['state'] = 'fail';
        $responseData['messages'][] = 'Chúng tôi đã xóa tài khoản.';
        $responseData['messages'][] = 'Rất xin lỗi khi đã làm phiền.';
        return view('auth.pages.resetpassword',[
            'responseData' => $responseData,
            'static' => $this->static,
        ]);
    }
    public function resetSubmit(Request $request){

        $validRequest = new ResetPasswordRequest;

        $validData = Validator::make($request->all(),$validRequest->rules(),$validRequest->messages());
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $resetPasswordUser = UserPasswordResetModel::where('code',$request->code)
                                                    ->where('completed',0)
                                                    ->first();
        if(!$resetPasswordUser){
            $responseData["fail"]["messages"] = 'Xác thực không hợp lệ.';
            return response()->json($responseData);
        }

        //change state
        $resetPasswordUser->completed = 1;
        $resetPasswordUser->save();

        $user = User::where('email', $resetPasswordUser->email)->first();
        $user->password = Hash::make($request->reset_password);

        $user->save();

        $responseData["success"]["messages"] = "Mật khẩu đã được thay đổi thành công.";
        return response()->json($responseData);
    }
}

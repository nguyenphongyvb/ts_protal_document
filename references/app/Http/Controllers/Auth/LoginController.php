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
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Session;

use App\Http\Requests\Auth\LoginRequest;

use App\Models\UserModel;

use App\Models\User;
use App\Services\SubmitForm\SubmitFormManagementService;
use Illuminate\Support\Facades\Log;
use Socialite;
use Validator;

class LoginController extends Controller
{
    private SubmitFormManagementService $SubmitFormService;

    function __construct()
    {
        $this->SubmitFormService = new SubmitFormManagementService();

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
    public function index(Request $request)
    {
        if (Auth::check())
            return redirect()->route('admin.deskboard');

        $this->static['css'][] = '/assets/auth/css/login.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Trang Login';

        return view('auth.pages.login', [
            'static' => $this->static,
        ]);
    }
    public function login(Request $request)
    {
        $this->SubmitFormService->addSubmitForm($request->ip());
        $responseData["isActiveCaptcha"] = $this->SubmitFormService->isActiveCaptcha($request->ip());

        $validRequest = new LoginRequest;

        $validData = Validator::make($request->all(), $validRequest->rules(), $validRequest->messages());
        if (!$validData->passes()){
            $responseData['errors'] = $validData->errors();
            return response()->json($responseData);
        }

        $username = $request->login_username;
        $password = $request->login_password;
        $source = $request->type;
        $remember = (isset($request->login_remember)) ? true : false;

        if ($remember === true) {
            Auth::attempt(['email' => $username, 'password' => $password, 'source' => $source], true);
        } else {
            Auth::attempt(['email' => $username, 'password' => $password, 'source' => $source], false);
        }

        if (Auth::check()) {
            $responseData["success"]["redirect"] = route('admin.deskboard');
            $responseData["success"]["messages"] = "Đăng nhập thành công";
            return response()->json($responseData);
        } else {
            $responseData["fail"]["messages"] = "ID và password không khớp";
            return response()->json($responseData);
        }
    }
    public function logout()
    {
        if (Auth::check()) {
            Auth::logout();
        }
        return redirect()->route('auth.login.index');
    }

    public function logoutSubmit()
    {
        if (Auth::check()) {
            Auth::logout();
        }
        $responseData['state'] = "logout success";

        return response()->json($responseData);
    }
    //social google, facebook, twitter, gifhub, vv..
    public function redirectProvider(Request $request, $social)
    {
        $request->session()->put('previousURL', URL::previous());
        Session::put('previousURL', URL::previous());

        if ($social == 'google') {
            return Socialite::driver($social)
                ->with(['hd' => '*'])
                ->stateless()
                ->redirect();
        } else {
            return Socialite::driver($social)->redirect();
        }
    }

    public function handleProviderCallback(Request $request, $social)
    {
        if ($social == 'google') {
            $user = Socialite::driver($social)
                ->stateless()
                ->user();
        } else {
            $user = Socialite::driver($social)
                ->fields(['name', 'first_name', 'last_name', 'email', 'gender', 'verified'])
                ->user();
        }
        //coincide email
        $checkCoincide = UserModel::select('email', 'source', 'roles')
            ->where('email', $user->email)
            ->where('source', '!=', $social)
            ->first();
        if ($checkCoincide) {
            $request->session()->flash('form_login_alert', 'Email ' . $checkCoincide->email . ' đã được đăng ký từ ' . $checkCoincide->source);
            return redirect(Session::get('previousURL'));
        }

        //exist email
        $authUser = UserModel::where('email', $user->email)
            ->where('source', $social)
            ->first();

        //have not existed email
        if (!$authUser) {
            $authUser = new UserModel;
            $authUser->actived = 1;
        }
        if ($social === 'google') {
            $authUser->first_name = $user->user['given_name'];
            $authUser->last_name = $user->user['family_name'];
        } else {
            $authUser->first_name = $user->user['first_name'];
            $authUser->last_name = $user->user['last_name'];
        }

        $authUser->email = $user->email;
        $authUser->password = Hash::make($user->token);
        $authUser->source = $social;
        $authUser->image = $user->avatar;

        $authUser->save();

        Auth::attempt(['email' => $authUser->email, 'password' => $user->token, 'source' => $authUser->source], false);

        return redirect(Session::get('previousURL'));
    }
}

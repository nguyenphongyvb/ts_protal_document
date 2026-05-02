<?php

namespace App\Http\Requests\Auth;

use App\Services\SubmitForm\SubmitFormManagementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    private SubmitFormManagementService $SubmitFormService;

    public function authorize()
    {
        return true;
    }
    public function __construct()
    {
        $this->SubmitFormService = new SubmitFormManagementService();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */

    public function rules()
    {

        $ip = request()->ip();
        $activedCaptcha = $this->SubmitFormService->isActiveCaptcha($ip);

        $rules = [
            'login_username' => 'required |email | min:6',
            'login_password' => 'required | min:6',
        ];
        if (Config::get('app.env') == 'local') {
            if ($activedCaptcha == true) {
            }
            return $rules;
        }
        if ($activedCaptcha == true) {
            $rules['g-recaptcha-response'] = 'required | captcha';
        }
        return $rules;
    }
    public function messages()
    {
        return [
            'login_username.required' => 'Email bắt buộc',
            'login_username.email' => 'Email phải có dạng abc123@def.xyz',
            'login_username.min' => 'Email nhất 6 ký tự',

            'login_password.required' => 'Mật khẩu là bắt buộc',
            'login_password.min' => 'Mật khẩu ít nhất 6 ký tự',

            'g-recaptcha-response.required' => 'Vui lòng ấn vào nút xác thực',
            'g-recaptcha-response.captcha' => 'Xác thực captcha lỗi, vui lòng thử lại.',
        ];
    }
}

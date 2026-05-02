<?php

namespace App\Http\Requests\Auth;

use App\Services\SubmitForm\SubmitFormManagementService;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
        $rules = [
            'register_last_name' => 'required|max:255',
            'register_first_name' => 'required|max:255',
            'register_email' => 'required|email|max:255',

            'register_phone' => 'max:255',

            'register_password_confirmation' => 'required',
            'register_password' => 'required|min:6|confirmed',
        ];
        $ip = request()->ip();
        $activedCaptcha = $this->SubmitFormService->isActiveCaptcha($ip);
        if ($activedCaptcha == true) {
            $rules['g-recaptcha-response'] = 'required | captcha';
        }
        return $rules;
    }
    public function messages()
    {
        return [
            'register_last_name.required' => 'Họ là bắt buộc',
            'register_last_name.max' => 'Họ không quá 255 ký tự',

            'register_first_name.required' => 'Tên là bắt buộc',
            'register_first_name.max' => 'Tên không quá 255 ký tự',

            'register_email.required' => 'Email bắt buộc',
            'register_email.email' => 'Email phải có dạng abc123@def.xyz',
            'register_email.max' => 'Email không quá 255 ký tự',

            'register_phone.max' => 'Điện thoại không quá 255 ký tự',

            'register_password_confirmation.required' => 'Xác nhận mật khẩu là bắt buộc',

            'register_password.required' => 'Mật khẩu là bắt buộc',
            'register_password.min' => 'Mật khẩu ít nhất 6 ký tự',

            'g-recaptcha-response.required' => 'Vui lòng ấn vào nút xác thực',
            'g-recaptcha-response.captcha' => 'Xác thực captcha lỗi, vui lòng thử lại.',
        ];
    }
}

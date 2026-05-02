<?php

namespace App\Http\Requests\Auth;

use App\Services\SubmitForm\SubmitFormManagementService;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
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
            'change_pass_id' => 'required',

            'change_pass_password_old' => 'required|min:6',

            'change_pass_password_confirmation' => 'required',
            'change_pass_password' => 'required|min:6|confirmed',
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
            'change_pass_id.required' => 'người dùng không tồn tại',

            'change_pass_password_old.required' => 'Mật khẩu cũ là bắt buộc',
            'change_pass_password_old.min' => 'Mật khẩu cũ ít nhất 6 ký tự',

            'change_pass_password_confirmation.required' => 'Xác nhận mật khẩu là bắt buộc',

            'change_pass_password.required' => 'Mật khẩu mới là bắt buộc',
            'change_pass_password.min' => 'Mật khẩu mới ít nhất 6 ký tự',

            'g-recaptcha-response.required' => 'Vui lòng ấn vào nút xác thực',
            'g-recaptcha-response.captcha' => 'Xác thực captcha lỗi, vui lòng thử lại.',
        ];
    }
}

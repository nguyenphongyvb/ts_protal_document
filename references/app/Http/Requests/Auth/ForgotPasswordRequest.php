<?php

namespace App\Http\Requests\Auth;

use App\Services\SubmitForm\SubmitFormManagementService;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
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
            'forgot_email' => 'required|email|min:6|exists:users,email',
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
            'forgot_email.required' => 'Email bắt buộc.',
            'forgot_email.email' => 'Email phải có dạng abc123@def.xyz',
            'forgot_email.min' => 'Email nhất 6 ký tự.',
            'forgot_email.exists' => 'Email không tồn tại.',
            'g-recaptcha-response.required' => 'Vui lòng ấn vào nút xác thực',
            'g-recaptcha-response.captcha' => 'Xác thực captcha lỗi, vui lòng thử lại.',
        ];
    }
}

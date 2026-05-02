<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'reset_password_confirmation' => 'required',
            'reset_password' => 'required|min:6|confirmed',
        ];
    }
    public function messages()
    {
        return [
            'reset_password.required'=> 'Mật khẩu là bắt buộc.',
            'reset_password.min'=> 'Mật khẩu phải có tối thiểu 6 ký tự.',
            'reset_password.confirmed'=> 'Xác nhận mật khẩu không khớp.',
            'reset_password_confirmation.required'=> 'Xác nhận mật khẩu là bắt buộc.',
        ];
    }
}


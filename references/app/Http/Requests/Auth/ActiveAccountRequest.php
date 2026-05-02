<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ActiveAccountRequest extends FormRequest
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
            'g-recaptcha-response' => 'required | captcha',
        ];
    }
    public function messages()
    {
        return [
            'g-recaptcha-response.required'=> 'Vui lòng ấn vào nút xác thực',            
            'g-recaptcha-response.captcha'=> 'Xác thực captcha lỗi, vui lòng thử lại.',
        ];
    }
}


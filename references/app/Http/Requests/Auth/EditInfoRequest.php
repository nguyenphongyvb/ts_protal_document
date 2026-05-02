<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class EditInfoRequest extends FormRequest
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
            'change_info_image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'change_info_id' => 'required',

            'change_info_last_name'=>'required|max:255',
            'change_info_first_name' => 'required|max:255',

            'change_info_phone' => 'max:255',
            'change_info_occupation' => 'max:255',
            'change_info_company' => 'max:255',

            'g-recaptcha-response' => 'required | captcha',
        ];
    }
    public function messages()
    {
        return [
            'change_info_id.required'=> 'người dùng không tồn tại',

            'change_info_last_name.required'=> 'Họ là bắt buộc',
            'change_info_last_name.max'=> 'Họ không quá 255 ký tự',

            'change_info_first_name.required'=> 'Tên là bắt buộc',
            'change_info_first_name.max'=> 'Tên không quá 255 ký tự',

            'change_info_phone.max'=> 'Điện thoại không quá 255 ký tự',
            'change_info_occupation.max'=> 'Điện thoại không quá 255 ký tự',
            'change_info_company.max'=> 'Điện thoại không quá 255 ký tự',

            'change_info_image.required'=> 'Vui lòng chèn ảnh.',
            'change_info_image.image'=> 'Chèn đùng file hình ảnh.',
            'change_info_image.mimes'=> 'Định dạng không hỗ trợ.',
            'change_info_image.max'=> 'Kích cỡ < 2mb.',

            'g-recaptcha-response.required'=> 'Vui lòng ấn vào nút xác thực',
            'g-recaptcha-response.captcha'=> 'Xác thực captcha lỗi, vui lòng thử lại.',
        ];
    }
}


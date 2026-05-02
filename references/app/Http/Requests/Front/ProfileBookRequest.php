<?php

namespace App\Http\Requests\Front;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileBookRequest extends FormRequest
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

    public function rules()
    {
        $validRequest = array(
            'receiver_name' => 'required|max:50',
            'receiver_phone' => 'required|max:50',

            'id_city' => 'required|numeric|digits_between:1,11',
            'id_dictrict' => 'required|numeric|digits_between:1,11',
            'id_block' => 'required|numeric|digits_between:1,11',

            'line_one' => 'required|max:255',
            'type' => 'required',
        );

        return $validRequest;

    }
    public function messages()
    {
        return [
            'receiver_name.required'=> 'Vui lòng nhập tên',
            'receiver_name.max'=> 'Tên tối đa 50 ký tự',

            'receiver_phone.required'=> 'Vui lòng nhập số điện thoại',
            'receiver_phone.max'=> 'số điện thoại tối đa 50 ký tự',

            'id_city.required'=> 'Vui lòng chọn tỉnh/thành phố',
            'id_city.numeric'=> 'Vui lòng chọn tỉnh/thành phố',
            'id_city.digits_between'=> 'Vui lòng chọn tỉnh/thành phố',

            'id_dictrict.required'=> 'Vui lòng chọn quận/huyện',
            'id_dictrict.numeric'=> 'Vui lòng chọn quận/huyện',
            'id_dictrict.digits_between'=> 'Vui lòng chọn quận/huyện',

            'id_block.required'=> 'Vui lòng chọn phường/xã',
            'id_block.numeric'=> 'Vui lòng chọn phường/xã',
            'id_block.digits_between'=> 'Vui lòng chọn phường/xã',

            'line_one.required'=> 'Vui lòng nhập số nhà/đường',
            'line_one.max'=> 'số nhà/đường tối đa 255 ký tự',

            'type.required'=> 'Vui lòng nhập loại điểm đến',

        ];
    }
}


<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TinyUploadTextareaRequest extends FormRequest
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
    public function rules($id=null)
    {

        $validRequest = array(
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        );

        return $validRequest;
    }
    public function messages()
    {
        return [
            'image.required'=> 'Vui lòng chèn ảnh.',
            'image.image'=> 'Chèn đùng file hình ảnh.',
            'image.mimes'=> 'Định dạng không hỗ trợ.',
            'image.max'=> 'Kích cỡ < 2mb.', 
        ];
    }
}


<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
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
            'name' => 'required|max:50',
            'address' => 'max:512',
            'phone'=>'max:20',
            'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:10240',
        );
        if($id)
            $validRequest['code'] = ['required','max:20',Rule::unique('warehouse_employees')->ignore($id)];
        else
            $validRequest['code'] = 'required|max:20|unique:warehouse_employees';

        return $validRequest;
    }
    public function messages()
    {
        return [
            'name.required'=> 'Vui lòng nhập tên',
            'name.max'=> 'Tên tối đa 50 ký tự',      
            
            'code.required'=> 'Vui lòng nhập mã',
            'code.max'=> 'mã tối đa 20 ký tự',   
            'code.unique'=> 'Mã bị trùng vui lòng chọn lại',

            'phone.max'=> 'Số điện thoại tối đa 20 ký tự',   

            'address.max'=> 'Địa chỉ tối đa 512 ký tự',

            'image.image'=> 'Vui lòng chọn file ảnh',   
            'image.max'=> 'Kích cỡ ảnh tối đa là 10MB',
            'image.mimes'=> 'Vui lòng chọn các kiểu tệp: jpeg,png,jpg,gif,svg',   
        ];
    }
}


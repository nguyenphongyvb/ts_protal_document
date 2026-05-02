<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => ':attribute phải được chấp thuận.',
    'active_url' => ':attribute không phải là url hợp lệ.',
    'after' => ':attribute phải là một ngày sau ngày :date.',
    'after_or_equal' => ':attribute phải là ngày sau hoặc bằng ngày :date.',
    'alpha' => ':attribute chỉ chứa những chữ cái.',
    'alpha_dash' => ':attribute chỉ chứa chữ, số, dấu "_" và dấu "-".',
    'alpha_num' => ':attribute chỉ chứa chữ và số.',
    'array' => ':attribute phải là một mảng array.',
    'before' => ':attribute phải là một ngày trước ngày :date.',
    'before_or_equal' => 'The :attribute phải trước hoặc bằng ngày :date.',
    'between' => [
        'numeric' => ':attribute phải nằm từ :min đến :max.',
        'file' => ':attribute phải nằm từ :min đến :max kilobytes.',
        'string' => ':attribute phải chứa từ :min đến :max ký tự.',
        'array' => ':attribute phải nằm từ :min đến :max phần tử.',
    ],
    'boolean' => ':attribute phải là true hoặc false.',
    'confirmed' => 'xác nhận :attribute không đúng.',
    'date' => ':attribute không đúng định dạng date.',
    'date_equals' => ':attribute phải bằng với ngày :date.',
    'date_format' => ':attribute không đúng với định dạng :format.',
    'different' => ':attribute và :other phải khác nhau.',
    'digits' => ':attribute phải có độ dài :digits số.',
    'digits_between' => ':attribute phải có độ dài từ :min đến :max số.',
    'dimensions' => 'Các cạnh của :attribute không đúng với yêu cầu.',
    'distinct' => 'Thuộc tính :attribute của trong phẩn tử mảng có sự trùng lặp.',
    'email' => ':attribute phải là một email hợp lệ.',
    'ends_with' => ':attribute phải kết thúc với một trong những giá trị sau: :values.',
    'exists' => ':attribute không tồn tại trong bảng dữ liệu.',
    'file' => ':attribute phải là một file.',
    'filled' => 'trường :attribute phải có một giá trị.',
    'gt' => [
        'numeric' => ':attribute phải lớn hơn :value.',
        'file' => ':attribute phải chứa file lớn hơn :value kilobytes.',
        'string' => 'độ dài :attribute phải lớn hơn :value ký tự.',
        'array' => 'mảng :attribute phải có nhiều hơn :value phần tử.',
    ],
    'gte' => [
        'numeric' => ':attribute phải lớn hơn hoặc bằng :value.',
        'file' => ':attribute chứa file có kích thước lớn hơn hoặc bằng :value kilobytes.',
        'string' => 'Độ dài của :attribute phải lớn hơn hoặc bằng :value ký tự.',
        'array' => 'Mãng :attribute phải có ít nhất :value phần tử.',
    ],
    'image' => ':attribute phải là một ảnh.',
    'in' => ':attribute lựa chọn không hợp lệ.',
    'in_array' => 'Trường :attribute không tồn tại trong :other.',
    'integer' => ':attribute phải là một số nguyên.',
    'ip' => ':attribute phải là một địa chỉ IP hợp lệ.',
    'ipv4' => ':attribute phải là một địa chỉ IPv4 hợp lệ.',
    'ipv6' => ':attribute phải là một địa chỉ IPv6 hợp lệ.',
    'json' => ':attribute phải là một chuỗi kiểu JSON hợp lệ.',
    'lt' => [
        'numeric' => ':attribute phải nhỏ hơn :value.',
        'file' => ':attribute phải chứa file có kích thước nhỏ hơn :value kilobytes.',
        'string' => 'độ dài :attribute phải nhỏ hơn :value ký tự.',
        'array' => 'Mảng :attribute phải ít hơn :value phần tử.',
    ],
    'lte' => [
        'numeric' => ':attribute nhỏ hơn hoặc bằng :value.',
        'file' => ':attribute phải chứa file nhỏ hơn hoặc bằng :value kilobytes.',
        'string' => 'độ dài :attribute phải nhỏ hơn hoặc bằng :value characters.',
        'array' => 'Mảng :attribute chỉ có nhiều nhất là :value phần tử.',
    ],
    'max' => [
        'numeric' => ':attribute không được lớn hơn :max.',
        'file' => ':attribute chứa file không được lớn hơn :max kilobytes.',
        'string' => 'Độ dài :attribute không được lớn hơn :max ký tự.',
        'array' => 'Mảng :attribute không được có nhiều hơn :max phần tử.',
    ],
    'mimes' => ':attribute phải là một file loại: :values.',
    'mimetypes' => 'The :attribute phải là một file loại: :values.',
    'min' => [
        'numeric' => ':attribute thấp nhất là :min.',
        'file' => ':attribute phải có kích thước nhỏ nhất là :min kilobytes.',
        'string' => 'Độ dài :attribute ít nhất phải là :min ký tự.',
        'array' => 'Mảng :attribute phải có ít nhất :min phần tử.',
    ],
    'not_in' => ':attribute được chọn thì không hợp lệ.',
    'not_regex' => 'Định dạng của :attribute không hợp lệ.',
    'numeric' => ':attribute phải là một số.',
    'password' => 'mật khẩu không chính xác.',
    'present' => 'Trường :attribute không được rỗng.',
    'regex' => 'Định dạng :attribute không hợp lệ.',
    'required' => 'Trường :attribute là bắt buộc.',
    'required_if' => 'Trường :attribute phải được nhập khi :other là :value.',
    'required_unless' => 'Trường :attribute phải được nhập trừ khi :other là :values.',
    'required_with' => 'Trường :attribute được yêu cầu khi :values không rỗng.',
    'required_with_all' => 'Trường :attribute được yêu cầu :values thì không rỗng.',
    'required_without' => 'Trường :attribute được yêu cầu khi :values rỗng.',
    'required_without_all' => 'Trường :attribute field được yêu cầu khi các :values là rỗng.',
    'same' => ':attribute và :other phải giống nhau.',
    'size' => [
        'numeric' => ':attribute phải là :size.',
        'file' => ':attribute chứa file có kích thước là :size kilobytes.',
        'string' => 'độ dài :attribute phải là :size ký tự.',
        'array' => 'Mảng :attribute phải chứa :size phần tử.',
    ],
    'starts_with' => ':attribute phải bắt đầu với một trong những giá trị sau: :values.',
    'string' => ':attribute phải là một chuỗi.',
    'timezone' => ':attribute phải là một múi giờ hợp lệ.',
    'unique' => ':attribute không độc nhất.',
    'uploaded' => ':attribute upload thất bại.',
    'url' => 'định dạng :attribute không phải là định dạng url hợp lệ.',
    'uuid' => ':attribute phải là một UUID hợp lệ.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [],

];

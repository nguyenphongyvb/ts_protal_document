<table class="list_table" id="list_table" width="100%">
    <tr class="list_row">
        <th class="list_th_checkbox">
            Chọn hết
        </th>
        <th class="list_th_name actived_column_sort" data_column="name" data_value="{{isset($listConfig->sorts['name'])?$listConfig->sorts['name']:null}}">
            Tên
        </th>
        <th class="list_th_image">
            Loại Giá Trị
        </th>
        <th class="list_th_value actived_column_sort" data_column="value" data_value="{{isset($listConfig->sorts['value'])?$listConfig->sorts['value']:null}}">
            Giá Trị
        </th>
        <th class="list_th_value "> 
            Kích Hoạt
        </th>
        <th class="list_th_command">
            Lệnh
        </th>
    </tr>
    @foreach($listItems as $item)
        <tr>
            <td class="list_td_checkbox">
                <input class="check_item" type="checkbox" data_id="{{$item->id}}" name="check_all_item_{{$item->id}}">
            </td>
            <td class="">
                {{$item->name}}
            </td>
            <td class="list_td_no">
                {{$item->value_type}}
            </td>
            <td class="list_td_no">
                {{ number_format($item->value, 0, ',', '.') }}
            </td>
            <td class="list_td_no">
                {{$item->status}}
            </td>
            <td class="list_td_command">
                <a href="{{route('admin.'.$labelRoute.'.edit',['id'=>$item->id])}}" >Sửa</a>
                <a href="javascript:void(0)" class="list_item_destroy_warn" data_id="{{$item->id}}" >Xóa</a>
            </td>
        </tr>
    @endforeach
</table>
@include('admin.components.scripts.list_content_table')

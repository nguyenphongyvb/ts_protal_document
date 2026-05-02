<table class="list_table" id="list_table" width="100%">
    <tr class="list_row">
        <th class="list_th_checkbox">
            <input type="checkbox" name="check_all_items" id="check_all_items">
        </th>
        <th class="list_th_no actived_column_sort" data_column="id" data_value="{{isset($listConfig->sorts['id'])?$listConfig->sorts['id']:null}}">
            STT
        </th>
        <th class="list_th_image">
            Ảnh
        </th>
        <th class="list_th_title actived_column_sort" data_column="name" data_value="{{isset($listConfig->sorts['name'])?$listConfig->sorts['name']:null}}">
            Tên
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
            <td class="list_td_no">
                {{$item->id}}
            </td>
            <td class="list_td_image">
                @if($item->image)
                    @if($item->source == "website")
                        <img src="{{'/'.$imagesDir['thumb'].'/'.$item->image}}" alt="{{$item->last_name}} {{$item->first_name}}">
                    @else 
                        <img src="{{$item->image}}" alt="{{$item->last_name}} {{$item->first_name}}">
                    @endif
                @else
                    <img src="{{'/assets/admin/images/no_photo.png'}}" alt="{{$item->last_name}} {{$item->first_name}}">    
                @endif
            </td>
            <td class="list_td_title">
                <a href="{{route('admin.'.$labelRoute.'.edit',['id'=>$item->id])}}" >{{$item->last_name}} {{$item->first_name}}</a>
            </td>
            <td class="list_td_command">
                <a href="{{route('admin.'.$labelRoute.'.edit',['id'=>$item->id])}}" >Sửa</a>
                <a href="javascript:void(0)" class="list_item_destroy_warn" data_id="{{$item->id}}" >Xóa</a>
            </td>
        </tr>
    @endforeach
</table>
@include('admin.components.scripts.list_content_table')
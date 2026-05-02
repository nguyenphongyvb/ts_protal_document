<table class="list_table" id="list_table" width="100%">
    <tr class="list_row">
        <th class="list_th_checkbox">
            <input type="checkbox" name="check_all_items" id="check_all_items">
        </th>
        <th class="list_th_no actived_column_sort" data_column="no" data_value="{{isset($listConfig->sorts['no'])?$listConfig->sorts['no']:null}}">
            STT
        </th>
        <th class="list_th_image">
            Hình Ảnh
        </th>
        <th class="list_th_title actived_column_sort" data_column="title" data_value="{{isset($listConfig->sorts['title'])?$listConfig->sorts['title']:null}}">
            Chủ đề
        </th>
        <th class="list_th_display actived_column_sort" data_column="status" data_value="{{isset($listConfig->sorts['status'])?$listConfig->sorts['status']:null}}" >
            Hiện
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
                {{$item->no}}
            </td>
            <td class="list_td_image">
                @if($item->image)
                    <img src="{{'/'.$imagesDir['thumb'].'/'.$item->image}}" alt="{{$item->title}}">
                @else
                    <img src="{{'/assets/admin/images/no_photo.png'}}" alt="{{$item->title}}">
                @endif
            </td>
            <td class="list_td_title">
                <a href="{{route('admin.'.$labelRoute.'.edit',['id'=>$item->id])}}" >{{$item->title}}</a>
            </td>
            <td class="list_td_display">
                @if($item->status == 1)
                    <input type="checkbox" class="change_status_items" data_id="{{$item->id}}" name="display_item_{{$item->id}}" checked="checked">
                @else
                    <input type="checkbox" class="change_status_items" data_id="{{$item->id}}" name="display_item_{{$item->id}}">
                @endif
            </td>
            <td class="list_td_command">
                <a href="{{route('admin.'.$labelRoute.'.edit',['id'=>$item->id])}}" >Sửa</a>
                <a href="javascript:void(0)" class="list_item_destroy_warn" data_id="{{$item->id}}" >Xóa</a>
            </td>
        </tr>
    @endforeach
</table>
@include('admin.components.scripts.list_content_table')

<table class="list_table" id="list_table" width="100%">
    <tr class="list_row">
        <th class="">
            Mã
        </th>
        <th class=" actived_column_sort" data_column="last_name" data_value="{{isset($listConfig->sorts['last_name'])?$listConfig->sorts['last_name']:null}}">
            Người Đặt
        </th>
        <th class=" actived_column_sort" data_column="created_at" data_value="{{isset($listConfig->sorts['created_at'])?$listConfig->sorts['created_at']:null}}">
            Ngày Đặt
        </th>
        <th class="text-end" >
            Tổng tiền
        </th>
        <th class="text-center actived_column_sort" data_column="state_code" data_value="{{isset($listConfig->sorts['state_code'])?$listConfig->sorts['state_code']:null}}" >
            Tình trạng
        </th>
        <th class="list_th_command">
            Lệnh
        </th>
    </tr>
    @foreach($listItems as $item)
        <tr>
            <td class="">
                {{$item->code}}
            </td>
            <td class="">
                {{$item->last_name}} {{$item->first_name}}
            </td>
            <td class="">
                {{date("d-m-Y H:i", strtotime($item->created_at))}}
            </td>
            <td class="text-end">
                {{number_format($item->total_amount + $item->ship_cost,0,",",".")}}
            </td>
            @if($item->state_code == 1)
            <td class="text-center text-danger">
            @elseif($item->state_code == 4)
            <td class="text-center text-success">
            @elseif($item->state_code == 9)
            <td class="text-center text-secondary">
            @else
            <td class="text-center text-primary">
            @endif
                {{$item->state_name}}
            </td>
            <td class="list_td_command">
                <a href="{{route('admin.'.$labelRoute.'.edit',['id'=>$item->id])}}" >Chỉnh Sửa</a>
            </td>
        </tr>
    @endforeach
</table>
@include('admin.components.scripts.list_content_table')

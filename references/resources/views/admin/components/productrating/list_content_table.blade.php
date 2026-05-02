<table class="list_table" id="list_table" width="100%">
    <tr class="list_row">
        <th class="">
            Sản Phẩm
        </th>
        <th class=" ">
            Người dùng
        </th>
        <th class="">
            Message
        </th>
        <th class="text-end" >
            Điểm
        </th>
        <th class="text-end" >
            Ngày
        </th>
        <th class="list_th_command">
            Lệnh
        </th>
    </tr>
    @foreach($listItems as $item)
        <tr>
            <td class="">
                {{$item->product->title}}
            </td>
            <td class="">
                {{$item->user->last_name}} {{$item->user->first_name}}
            </td>
            <td class="">
                {{$item->message}}
            </td>
            <td class="text-end">
                {{$item->point}}
            </td>
            <td class="">
                {{date("d-m-Y H:i", strtotime($item->created_at))}}
            </td>
            <td class="list_td_command">
                <a href="/san-pham/{{$item->product->slug}}" target="_blank">Chỉnh Sửa</a>
            </td>
        </tr>
    @endforeach
</table>
@include('admin.components.scripts.list_content_table')

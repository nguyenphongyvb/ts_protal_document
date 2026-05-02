<div class="modify_remote_board">
    @include('admin.components.command_bar.edit_command')

    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        @if(isset($groupLv3s))
        <div class = "modify_item_field_group">
            <label for="">Nhóm hàng Áp Dụng Chiết Khấu</label>
            <select name="productlv3" id="productlv3">
                <option value= "">Chọn Group Lv3...</option>
                @foreach($groupLv3s as $groupLv3)
                        <option
                        @if($groupLv3->id == $item->id) selected
                        @endif
                        value="{{$groupLv3->id}}" data_parent="{{$groupLv3->id_kiotviet_lv2}}">{{$groupLv3->title}}</option>
                @endforeach
            </select>
        </div>
    @endif
        <div class = "modify_item_field_group">
            <label for="name">Tên</label>
            <input class= "modify_item_input" type="text" name="name" id="name" value="{{ $item->name }}">
        </div>
        <div class = "modify_item_field_group">
            <label for="value_type">Loại Giá Trị </label>
            <label>
                <label>%</label><input type="radio" value="rate" name="value_type"
                    @if ($item->value_type == 'rate') checked @endif>
                <label>VNĐ</label><input type="radio" value="value" name="value_type"
                    @if ($item->value_type == 'value') checked @endif>
            </label>
        </div>
        <div class = "modify_item_field_group">
            <label for="value">Giá Trị Khuyến Mãi</label>
            <input class= "modify_item_input" type="text" name="value_show" id="value_show"
                value="{{number_format($item->value , 0, ',', '.')}}">
            <input class= "modify_item_input" type="hidden" name="value" id="value" value="{{ $item->value }}">
        </div>
        {{-- <div class = "modify_item_field_group">
            <label for="value">Điều kiện khuyến mãi</label>
            <input class= "modify_item_input" type="text" name="condition_show" id="condition_show" value="{{number_format($item->condition , 0, ',', '.')}}">
            <input class= "modify_item_input" type="hidden" name="condition" id="condition"  value="{{ $item->condition }}">
        </div> --}}
        <div class = "modify_item_field_group">
            <label for="">
                <label for="status">Kích Hoạt</label>
                <input type="checkbox" name="status" id="status" @if ($item->status == 'active') checked @endif>
            </label>
        </div>
    </form>
</div>
@include('admin.components.scripts.modify')
@include('admin.components.scripts.tiny_textarea')
<script>
    $("#value_show").on('keyup', function() {
        let show = $(this).attr('id');
        let hide = $("#value").attr('id');
        number_format_input(show, hide, 0, 0);
    })
    $("#condition_show").on('keyup', function() {
        let show = $(this).attr('id');
        let hide = $("#condition").attr('id');
        number_format_input(show, hide, 0, 0);
    })
</script>

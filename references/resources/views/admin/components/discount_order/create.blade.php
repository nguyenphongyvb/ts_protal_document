<div class="modify_remote_board">
    @include('admin.components.command_bar.create_command')

    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class = "modify_item_field_group">
            <label for="name">Tên</label>
            <input class= "modify_item_input" type="text" name="name" id="name" placeholder="Tên...">
        </div>
        <div class = "modify_item_field_group">
            <label for="value_type">Loại Giá Trị </label>
            <label>
                <label>%</label><input type="radio" value="rate" name="value_type"
                    >
                <label>VNĐ</label><input type="radio" value="value" name="value_type"
                    >
            </label>
        </div>
        <div class = "modify_item_field_group">
            <label for="value">Giá Trị Khuyến Mãi</label>
            <input class= "modify_item_input" type="text" name="value_show" id="value_show">
            <input class= "modify_item_input" type="hidden" name="value" id="value">
        </div>
        <div class = "modify_item_field_group">
            <label for="value">Giá trị đơn tối thiểu để khuyến mãi(VNĐ)</label>
            <input class= "modify_item_input" type="text" name="condition_show" id="condition_show">
            <input class= "modify_item_input" type="hidden" name="condition" id="condition">
        </div>
        <div class = "modify_item_field_group">
            <label for="">
                <label for="status">Kích Hoạt</label>
                <input type="checkbox" name="status" id="status">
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

<div class="modify_remote_board">
    @include('admin.components.command_bar.create_command')

    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class = "modify_item_field_group">
            <label>Phân Quyền Cho Vai Trò</label>
            <div class="options">
                @if(isset($permissions))
                    @foreach($permissions as $permission)
                        <label for="permissions_{{$permission->code}}">
                            <input type="checkbox" name="permissions[]" id="permissions_{{$permission->code}}" value="{{$permission->code}}">
                            {{$permission->name}}
                        </label>
                    @endforeach
                @endif
            </div>
        </div>
        <div class = "modify_item_field_group">
            <label for="sku">Số Thứ Tự</label>
            <input class= "modify_item_input" type="text" name="no" id="no" placeholder="nhập mã kho...">
        </div>
        <div class = "modify_item_field_group">
            <label for="name">Tên (*)</label>
            <input class= "modify_item_input" type="text" name="name" id="name" placeholder="nhập tên...">
        </div>
        <div class = "modify_item_field_group">
            <label for="description">Mô Tả</label>
            <textarea name="description" data-format-rule="false" id="description" cols="30" rows="5" placeholder="nhập mô tả..." ></textarea>
        </div>
        <div class = "modify_item_field_group">
            <label for="status">
            <input type="checkbox" name="status" id="status" checked="checked">
            Hiển thị</label>
        </div>
    </form>
</div>
@include('admin.components.scripts.modify')



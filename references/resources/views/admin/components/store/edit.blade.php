<div class="modify_remote_board">
    @include('admin.components.command_bar.edit_command')

    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class = "modify_item_field_group">
            <div id="image_present_box" class="image_present_box">
                @if($item->image)
                    <img src="{{'/'.$imagesDir['standard'].'/'.$item->image}}" alt="{{$item->name}}" id="image_present">
                    <a href="javascript:void(0)" class="image_present_delete " id="image_present_delete">Xóa</a>
                    <input type="checkbox" name="no_photo" id="no_photo" class="hidden" />
                @else
                    <img src="/assets/admin/images/no_photo.png" alt="no photo" id="image_present">
                    <a href="javascript:void(0)" class="image_present_delete hidden " id="image_present_delete">Xóa</a>
                @endif
            </div>
            <input type="file" name="image" id="image" accept="image/*" />
        </div>

        <div class = "modify_item_field_group">
            <label for="no">STT</label>
            <input class= "modify_item_input" type="number" name="no" id="no" placeholder="nhập số thứ tự..." value="{{$item->no}}" />
        </div>
        <div class = "modify_item_field_group">
            <label for="name">Tên (*)</label>
            <input class= "modify_item_input" type="text" name="name" id="name" placeholder="nhập tên..." value="{{$item->name}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="description">Mô Tả</label>
            <textarea name="description" id="description" cols="30" rows="5" placeholder="nhập mô tả...">{{$item->description}}</textarea>
        </div>

        <div class = "modify_item_field_group">
            <label for="address">Địa Chỉ</label>
            <input class= "modify_item_input" type="text" name="address" id="address" placeholder="nhập địa chỉ..." value="{{$item->address}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="phone">Điện Thoại</label>
            <input class= "modify_item_input" type="text" name="phone" id="phone" placeholder="nhập điện thoại..." value="{{$item->phone}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="map">Iframe Map</label>
            <textarea name="map" id="map" cols="30" rows="5" placeholder="nhập iframe map..." >{{$item->map}}</textarea>
        </div>

        <div class = "modify_item_field_group">
            <label for="status">
            <input type="checkbox" name="status" id="status" {{($item->status) ? 'checked="checked"': null }}>
            Hiển thị</label>
        </div>
    </form>
</div>
@include('admin.components.scripts.modify')
@include('admin.components.scripts.tiny_textarea')

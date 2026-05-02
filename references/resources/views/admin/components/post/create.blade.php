<div class="modify_remote_board">
    @include('admin.components.command_bar.create_command')

    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class = "modify_item_field_group">
            <div id="image_present_box" class="image_present_box">
                <img src="/assets/admin/images/no_photo.png" alt="no photo" id="image_present">
                <a href="javascript:void(0)" class="image_present_delete hidden " id="image_present_delete">Xóa</a>
            </div>
            <input type="file" name="image" id="image" accept="image/*" />
        </div>
        <div class="modify_item_field_group">
            <label>Danh mục cấp 1 (*)</label>
            <select name="group_lv1" id="group_lv1" data_child="group_lv2" title="Vui lòng chọn danh mục cấp 1">
                <option value= "">Choose...</option>
                @foreach($groupLv1s as $groupLv1)
                <option value="{{$groupLv1->id}}">{{$groupLv1->title}}</option>
                @endforeach
            </select>
        </div>
        <div class="modify_item_field_group">
            <label>Danh mục cấp 2 (*)</label>
            <select name="group_lv2" id="group_lv2" data_child="group_lv3" title="Vui lòng chọn danh mục cấp 2">
                <option value= "">Choose...</option>
                @foreach($groupLv2s as $groupLv2)
                <option value="{{$groupLv2->id}}" data_parent="{{$groupLv2->id_post_lv1}}">{{$groupLv2->title}}</option>
                @endforeach
            </select>
        </div>
        <div class="modify_item_field_group">
            <label>Danh mục cấp 3 (*)</label>
            <select name="group_lv3" id="group_lv3" title="Vui lòng chọn danh mục cấp 3">
                <option value= "">Choose...</option>
                @foreach($groupLv3s as $groupLv3)
                <option value="{{$groupLv3->id}}" data_parent="{{$groupLv3->id_post_lv2}}">{{$groupLv3->title}}</option>
                @endforeach
            </select>
        </div>
        <div class = "modify_item_field_group">
            <label for="no">STT</label>
            <input class= "modify_item_input" type="number" name="no" id="no" placeholder="số thứ tự...">
        </div>
        <div class = "modify_item_field_group">
            <label for="title">Tên (*)</label>
            <input class= "modify_item_input" type="text" name="title" id="title" placeholder="nhập tên...">
        </div>

        <div class = "modify_item_field_group">
            <label for="title">Tác Giả</label>
            <input class= "modify_item_input" type="text" name="author" id="author" placeholder="nhập tác giả...">
        </div>

        <div class = "modify_item_field_group">
            <label for="slug">Đường dẫn</label>
            <input class= "modify_item_input" type="text" name="slug" id="slug" placeholder="nhập đường dẫn...">
        </div>
        <div class = "modify_item_field_group">
            <label for="description">Mô Tả</label>
            <textarea name="description" id="description" cols="30" rows="5" placeholder="nhập mô tả..." ></textarea>
        </div>
        <div class = "modify_item_field_group">
            <label for="meta_title">Title SEO</label>
            <input class= "modify_item_input" type="text" name="meta_title" id="meta_title" placeholder="nhập tên seo...">
        </div>
        <div class = "modify_item_field_group">
            <label for="meta_keywords">Từ Khóa SEO</label>
            <textarea name="meta_keywords" id="meta_keywords" cols="30" rows="5" placeholder="nhập từ khóa seo..." ></textarea>
        </div>
        <div class = "modify_item_field_group">
            <label for="meta_description">Mô Tả SEO</label>
            <textarea name="meta_description" id="meta_description" cols="30" rows="5" placeholder="nhập mô tả seo..." ></textarea>
        </div>

        <div class = "modify_item_field_group">
            <label for="status">
            <input type="checkbox" name="status" id="status" checked="checked">
            Hiển thị</label>
        </div>
        <div class = "modify_item_field_group">
            <label for="package">Thông tin chi tiết</label>
            <textarea class="mytextarea" name="content" id="content" cols="30" rows="30"></textarea>
        </div>
    </form>
</div>
@include('admin.components.scripts.modify')
@include('admin.components.scripts.tiny_textarea')




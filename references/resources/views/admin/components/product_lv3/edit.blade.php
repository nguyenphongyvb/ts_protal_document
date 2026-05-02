<div class="modify_remote_board">
    @include('admin.components.command_bar.edit_command')

    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class = "modify_item_field_group">
            <div id="image_present_box" class="image_present_box">
                @if($item->image)
                    <img src="{{'/'.$imagesDir['standard'].'/'.$item->image}}" alt="{{$item->title}}" id="image_present">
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
            <input class= "modify_item_input" type="number" name="no" id="no" placeholder="nhập stt..." value="{{$item->no}}">
        </div>

        <div class="modify_item_field_group">
            <label>Danh mục cấp 1 (*)</label>
            <select name="group_lv1" id="group_lv1" data_child="group_lv2" title="Vui lòng chọn danh mục cấp 1">
                <option value= "">Choose...</option>
                @foreach($groupLv1s as $groupLv1)
                    @if($item->id_kiotviet_lv1 == $groupLv1->id_kiotviet)
                        <option value="{{$groupLv1->id_kiotviet}}" selected>{{$groupLv1->title}}</option>
                    @else
                        <option value="{{$groupLv1->id_kiotviet}}" disabled>{{$groupLv1->title}}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <div class="modify_item_field_group">
            <label>Danh mục cấp 2 (*)</label>
            <select name="group_lv2" id="group_lv2" data_child="group_lv3" title="Vui lòng chọn danh mục cấp 2">
                <option value= "">Choose...</option>
                @foreach($groupLv2s as $groupLv2)
                    @if($item->id_kiotviet_lv2 == $groupLv2->id_kiotviet)
                        <option value="{{$groupLv2->id_kiotviet}}" data_parent="{{$groupLv2->id_kiotviet_lv1}}" selected>{{$groupLv2->title}}</option>
                    @else
                        <option value="{{$groupLv2->id_kiotviet}}" data_parent="{{$groupLv2->id_kiotviet_lv1}}" disabled>{{$groupLv2->title}}</option>
                    @endif
                @endforeach
            </select>
        </div>

        <div class = "modify_item_field_group">
            <label for="title">Tên (*)</label>
            <input class= "modify_item_input" type="text" name="title" id="title" placeholder="nhập tên..." value="{{$item->title}}">
        </div>

        <div class = "modify_item_field_group">
            <label for="slug">Đường dẫn</label>
            <input class= "modify_item_input" type="text" name="slug" id="slug" placeholder="nhập đường dẫn..." value="{{$item->slug}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="description">Mô Tả</label>
            <textarea name="description" id="description" cols="30" rows="5" placeholder="nhập mô tả...">{{$item->description}}</textarea>
        </div>

        <div class = "modify_item_field_group">
            <label for="meta_title">Title SEO</label>
            <input class= "modify_item_input" type="text" name="meta_title" id="meta_title" placeholder="nhập tên seo..." value="{{$item->meta_title}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="meta_keywords">Từ Khóa SEO</label>
            <textarea name="meta_keywords" id="meta_keywords" cols="30" rows="5" placeholder="nhập từ khóa seo..." >{{$item->meta_keywords}}</textarea>
        </div>
        <div class = "modify_item_field_group">
            <label for="meta_description">Mô Tả SEO</label>
            <textarea name="meta_description" id="meta_description" cols="30" rows="5" placeholder="nhập mô tả seo..." >{{$item->meta_description}}</textarea>
        </div>

        <div class = "modify_item_field_group">
            <label for="status">
            <input type="checkbox" name="status" id="status" {{($item->status) ? 'checked="checked"': null }}>
            Hiển thị</label>
        </div>
        <div class = "modify_item_field_group">
            <label for="package">Thông tin chi tiết</label>
            <textarea class="mytextarea" name="content" id="content" cols="30" rows="30">{{$item->content}}</textarea>
        </div>
    </form>
</div>
<script>
    $("#description").keyup(function(){
       var inputDescription = $(this).val();
       if (inputDescription.length > 1000) {
         var limitedDesctiption = inputDescription.substring(0, 1000);
         $(this).val(limitedDesctiption);
       }
     });
   $("#meta_description").keyup(function(){
       var inputDescription = $(this).val();
       if (inputDescription.length > 160) {
         var limitedDesctiption = inputDescription.substring(0, 160);
         $(this).val(limitedDesctiption);
       }
     });
   $("#meta_title").keyup(function(){
       var inputDescription = $(this).val();
       if (inputDescription.length > 60) {
         var limitedDesctiption = inputDescription.substring(0, 60);
         $(this).val(limitedDesctiption);
       }
     });
</script>
@include('admin.components.scripts.modify')
@include('admin.components.scripts.tiny_textarea')

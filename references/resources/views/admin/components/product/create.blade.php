<div class="modify_remote_board">
    @include('admin.components.command_bar.create_command')
    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class="product_characters">
            <div class = "modify_item_field_group">
                <label for="no">STT</label>
                <input class= "modify_item_input" type="number" name="no" id="no" placeholder="nhập stt...">
            </div>
            <div class="modify_item_field_group">
                <label>Danh mục cấp 1 (*)</label>
                <select name="group_lv1" id="group_lv1" data_child="group_lv2" title="Vui lòng chọn danh mục cấp 1">
                    <option value= "">Choose...</option>
                    @foreach($groupLv1s as $groupLv1)
                    <option value="{{$groupLv1->id_kiotviet}}">{{$groupLv1->title}}</option>
                    @endforeach
                </select>
            </div>
            <div class="modify_item_field_group">
                <label>Danh mục cấp 2 (*)</label>
                <select name="group_lv2" id="group_lv2" data_child="group_lv3" title="Vui lòng chọn danh mục cấp 2">
                    <option value= "">Choose...</option>
                    @foreach($groupLv2s as $groupLv2)
                    <option value="{{$groupLv2->id_kiotviet}}" data_parent="{{$groupLv2->id_kiotviet_lv1}}">{{$groupLv2->title}}</option>
                    @endforeach
                </select>
            </div>
            <div class="modify_item_field_group">
                <label>Danh mục cấp 3 (*)</label>
                <select name="group_lv3" id="group_lv3" title="Vui lòng chọn danh mục cấp 3">
                    <option value= "">Choose...</option>
                    @foreach($groupLv3s as $groupLv3)
                    <option value="{{$groupLv3->id_kiotviet}}" data_parent="{{$groupLv3->id_kiotviet_lv2}}">{{$groupLv3->title}}</option>
                    @endforeach
                </select>
            </div>

        </div>
        <div class="product_information">
        <div class = "modify_item_field_group">
                <label for="code">Mã Sản Phẩm KiotViet (*)</label>
                <input class= "modify_item_input" type="text" name="code_kiotviet" id="code_kiotviet" placeholder="nhập nhập mã phẩm...">
            </div>
            <div class = "modify_item_field_group">
                <label for="sku">Mã BarCode</label>
                <input class= "modify_item_input" type="text" name="bar_code" id="bar_code" placeholder="nhập mã kho...">
            </div>
            <div class = "modify_item_field_group">
                <label for="title">Tên (*)</label>
                <input class= "modify_item_input" type="text" name="title" id="title" placeholder="nhập tên...">
            </div>

            <div class = "modify_item_field_group">
                <label for="slug">Đường dẫn</label>
                <input class= "modify_item_input" type="text" name="slug" id="slug" placeholder="nhập đường dẫn...">
            </div>
            <div class = "modify_item_field_group">
                <label for="title">Thương Hiệu</label>
                <input class= "modify_item_input" type="text" name="brand" id="brand" placeholder="nhập thương hiệu...">
                </div>
            </div>
            <div class = "modify_item_field_group">
                <label for="description">Mô Tả</label>
                <textarea name="description" id="description" cols="30" rows="5" placeholder="nhập mô tả..." ></textarea>
            </div>
            <div class = "modify_item_field_group">
                <label for="status">
                <input type="checkbox" name="status" id="status" checked="checked">
                Hiển thị</label>
            </div>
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
            <label for="package">Thông tin chi tiết</label>
            <textarea class="mytextarea" name="content" id="content" cols="30" rows="30"></textarea>
        </div>
    </form>
</div>
<script>
    $(document).ready(function(){
        $(".change_number_form").each(function(){
           $(this).children(".change_number_form_show").eq(0).keyup(function(){
                var showNode = $(this).get(0);
                var hideNode = $(this).parent().children(".change_number_form_hide").get(0);
                number_format_input_node(showNode, hideNode,2,2);
           });
        });

        $("#product_block_add").on('click',function(){
            var clone = $("#product_blocks").children('.product_block').eq(0).clone();
            clone.find("input[type=text").each(function(){
                $(this).val("");
            });
            clone.find("input[type=checkbox").each(function(){
                $(this).prop("checked",false);
            });
            clone.append('<div class = "product_block_delete"><a href="javascript:void(0)" class="product_block_delete_button"><img src="/assets/admin/images/svg/x-lg.svg" /></a></div>');
            clone.find(".change_number_form").each(function(){
                $(this).children(".change_number_form_show").eq(0).keyup(function(){
                    var showNode = $(this).get(0);
                    var hideNode = $(this).parent().children(".change_number_form_hide").get(0);
                    number_format_input_node(showNode, hideNode,2,2);
                });
            });
            clone.find(".product_block_delete").eq(0).on('click',function(){
                $(this).parent().remove();
            });
            clone.appendTo("#product_blocks");
        });


    });
</script>
@include('admin.components.scripts.modify')
@include('admin.components.product.tiny_textarea')






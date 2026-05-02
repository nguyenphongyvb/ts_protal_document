<div class="modify_remote_board">
    @include('admin.components.command_bar.edit_command')
    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class="product_characters">
            <div class = "modify_item_field_group">
                <label for="no">STT</label>
                <input class= "modify_item_input" type="number" name="no" id="no" placeholder="nhập stt..."
                    value="{{ $item->no }}">
            </div>
            <div class="modify_item_field_group">
                <label>Danh mục cấp 1 (*)</label>
                <select name="group_lv1" id="group_lv1" data_child="group_lv2" title="Vui lòng chọn danh mục cấp 1">
                    <option value= "">Choose...</option>
                    @foreach ($groupLv1s as $groupLv1)
                        @if ($item->id_kiotviet_lv1 == $groupLv1->id_kiotviet)
                            <option value="{{ $groupLv1->id_kiotviet }}" selected>{{ $groupLv1->title }}</option>
                        @else
                            <option value="{{ $groupLv1->id_kiotviet }}" disabled>{{ $groupLv1->title }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="modify_item_field_group">
                <label>Danh mục cấp 2 (*)</label>
                <select name="group_lv2" id="group_lv2" data_child="group_lv3" title="Vui lòng chọn danh mục cấp 2">
                    <option value= "">Choose...</option>
                    @foreach ($groupLv2s as $groupLv2)
                        @if ($item->id_kiotviet_lv2 == $groupLv2->id_kiotviet)
                            <option value="{{ $groupLv2->id_kiotviet }}" data_parent="{{ $groupLv2->id_kiotviet_lv1 }}"
                                selected>{{ Str::limit($groupLv2->title, 45) }}</option>
                        @else
                            <option value="{{ $groupLv2->id_kiotviet }}" data_parent="{{ $groupLv2->id_kiotviet_lv1 }}"
                                disabled>{{ Str::limit($groupLv2->title, 45) }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="modify_item_field_group">
                <label>Danh mục cấp 3 (*)</label>
                <select name="group_lv3" id="group_lv3" title="Vui lòng chọn danh mục cấp 2">
                    <option value= "">Choose...</option>
                    @foreach ($groupLv3s as $groupLv3)
                        @if ($item->id_kiotviet_lv3 == $groupLv3->id_kiotviet)
                            <option value="{{ $groupLv3->id_kiotviet }}"
                                data_parent="{{ $groupLv3->id_kiotviet_lv2 }}" selected>
                                {{ Str::limit($groupLv3->title, 45) }}</option>
                        @else
                            <option value="{{ $groupLv3->id_kiotviet }}"
                                data_parent="{{ $groupLv3->id_kiotviet_lv2 }}" disabled>
                                {{ Str::limit($groupLv3->title, 45) }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="modify_item_field_group">
                <label>Thuế giá trị gia tăng</label>
                <select name="tax_product" id="tax_product" title="Vui lòng chọn thuế">
                    <option value="null">Chọn thuế</option>
                    @foreach ($tax_products as $tax_product)
                        @if ($item->tax_product_code === $tax_product->tax_code)
                            <option value="{{ $tax_product->tax_code }}" selected>{{ $tax_product->name }}</option>
                        @else
                            <option value="{{ $tax_product->tax_code }}">{{ $tax_product->name }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            {{-- bao hanh --}}
            <div class="modify_item_field_group">
                <div>
                    <input type="radio" id="Default" name="warranty-radio" value="Default"
                        onclick="toggleInputs(false)" @if (!isset($warrantyDay['day']) && !isset($warrantyDay['month']) && !isset($warrantyDay['year'])) checked @endif>
                    <label for="Default">Mặc Định - Liên Hệ</label>

                    <input type="radio" id="Yes" name="warranty-radio" value="Yes"
                        onclick="toggleInputs(true)" @if (
                            $warrantyDay['day'] != 'NOWA' &&
                                (isset($warrantyDay['day']) || isset($warrantyDay['month']) || isset($warrantyDay['year']))) checked @endif>
                    <label for="Yes">Có bảo hành</label>

                    <input type="radio" id="No" name="warranty-radio" value="No"
                        onclick="toggleInputs(false)" @if ($warrantyDay['day'] === 'NOWA' && $warrantyDay['month'] === 'NOWA' && $warrantyDay['year'] === 'NOWA') checked @endif>
                    <label for="No">Không bảo hành</label>
                </div>
            </div>
            <div class="modify_item_field_group">
                <div class="warranty-container ">
                    <label>Ngày</label>
                    <input class= "modify_item_input" type="number" id="day-warranty" name="day" min="1"
                        max="31" placeholder="số ngày" value="{{ $warrantyDay['day'] }}">
                    <label>Tháng</label>
                    <input class= "modify_item_input" type="number" id="month-warranty" name="month" min="1"
                        max="12" placeholder="số tháng" value="{{ $warrantyDay['month'] }}">
                    <label>Năm</label>
                    <input class= "modify_item_input" type="number" id="year-warranty" name="year" min="1"
                        max="100" placeholder="số năm" value="{{ $warrantyDay['year'] }}"><br>
                    <label style="color: red">*Lưu ý: Biểu thị số lượng thời gian bảo hành</label>
                </div>
            </div>
            {{-- bao hanh --}}
        </div>

        <div class="product_information">

            <div class = "modify_item_field_group">
                <label for="code">Mã Sản Phẩm KiotViet(*)</label>
                <input class= "modify_item_input" type="text" name="code_kiotviet" id="code_kiotviet"
                    placeholder="nhập nhập mã phẩm..." value="{{ $item->code_kiotviet }}">
            </div>
            <div class = "modify_item_field_group">
                <label for="sku">Mã Kho (*)</label>
                <input class= "modify_item_input" type="text" name="bar_code" id="bar_code"
                    placeholder="nhập mã kho..." value="{{ $item->bar_code }}" />
            </div>
            <div class = "modify_item_field_group">
                <label for="title">Tên (*)</label>
                <input class= "modify_item_input" type="text" name="title" id="title"
                    placeholder="nhập tên..." value="{{ $item->title }}">
            </div>
            <div class = "modify_item_field_group">
                <label for="slug">Đường dẫn</label>
                <input class= "modify_item_input" type="text" name="slug" id="slug"
                    placeholder="nhập đường dẫn..." value="{{ $item->slug }}">
            </div>
            <div class = "modify_item_field_group">
                <label for="title">Thương Hiệu</label>
                <input class= "modify_item_input" type="text" name="brand" id="brand"
                    placeholder="nhập thương hiệu..." value="{{ $item->brand }}">
            </div>
        </div>
        <div class = "modify_item_field_group">
            <label for="description">Mô Tả</label>
            <textarea name="description" id="description" cols="30" rows="5" placeholder="nhập mô tả...">{{ $item->description }}</textarea>
        </div>
        <div class = "modify_item_field_group">
            <label for="status">
                <input type="checkbox" name="status" id="status"
                    {{ $item->status ? 'checked="checked"' : null }}>
                Hiển thị</label>
        </div>
</div>

@if (isset($item->images_kiotviet))
    <div class="product_images">
        @foreach ($item->images_kiotviet as $image)
            <div class="image_thumb">
                <img src="{{ $image }}" />
            </div>
        @endforeach

    </div>
@endif

<div class = "modify_item_field_group">
    <label for="meta_title">Title SEO</label>
    <input class= "modify_item_input" type="text" name="meta_title" id="meta_title"
        placeholder="nhập tên seo..." value="{{ $item->meta_title }}">
</div>
<div class = "modify_item_field_group">
    <label for="meta_keywords">Từ Khóa SEO</label>
    <textarea name="meta_keywords" id="meta_keywords" cols="30" rows="5" placeholder="nhập từ khóa seo...">{{ $item->meta_keywords }}</textarea>
</div>
<div class = "modify_item_field_group">
    <label for="meta_description">Mô Tả SEO</label>
    <textarea name="meta_description" id="meta_description" cols="30" rows="5"
        placeholder="nhập mô tả seo...">{{ $item->meta_description }}</textarea>
</div>
<div class = "modify_item_field_group">
    <label for="package" id="detail-content-title">Thông tin chi tiết</label>
    <textarea class="mytextarea" name="content" id="content" cols="30" rows="30">{{ $item->content }}</textarea>
</div>
</form>
 {{-- Đoạn này sẽ include 1 blade thông tin edit post relation --}}
   @include('admin.components.product.post_relation')
</div>
<script>
    $(document).ready(function() {
        toggleInputs(Yes);
        //add separator
        $(".change_number_form").each(function() {
            $(this).children(".change_number_form_show").eq(0).keyup(function() {
                var showNode = $(this).get(0);
                var hideNode = $(this).parent().children(".change_number_form_hide").get(0);
                number_format_input_node(showNode, hideNode, 2, 2);
            });
        });
        //click delete block
        $("#product_blocks").find(".product_block_delete").each(function() {
            $(this).on('click', function() {
                $(this).parent().remove();
            });
        });
        //add more block
        $("#product_block_add").on('click', function() {
            var clone = $("#product_blocks").children('.product_block').eq(0).clone();
            clone.find("input[type=text").each(function() {
                $(this).val("");
            });
            clone.find("input[type=checkbox").each(function() {
                $(this).prop("checked", false);
            });
            clone.append(`
            <div class = "product_block_delete">
                <a href="javascript:void(0)" class="product_block_delete_button">
                    <img src="/assets/admin/images/svg/x-lg.svg" />
                </a>
            </div>`);
            clone.find(".change_number_form").each(function() {
                $(this).children(".change_number_form_show").eq(0).keyup(function() {
                    var showNode = $(this).get(0);
                    var hideNode = $(this).parent().children(".change_number_form_hide")
                        .get(0);
                    number_format_input_node(showNode, hideNode, 2, 2);
                });
            });
            clone.find(".product_block_delete").eq(0).on('click', function() {
                $(this).parent().remove();
            });
            clone.appendTo("#product_blocks");
        });
    });

    $("#description").keyup(function() {
        var inputDescription = $(this).val();
        if (inputDescription.length > 1000) {
            var limitedDesctiption = inputDescription.substring(0, 1000);
            $(this).val(limitedDesctiption);
        }
    });
    $("#meta_description").keyup(function() {
        var inputDescription = $(this).val();
        if (inputDescription.length > 160) {
            var limitedDesctiption = inputDescription.substring(0, 160);
            $(this).val(limitedDesctiption);
        }
    });
    $("#meta_title").keyup(function() {
        var inputDescription = $(this).val();
        if (inputDescription.length > 60) {
            var limitedDesctiption = inputDescription.substring(0, 60);
            $(this).val(limitedDesctiption);
        }
    });

    function toggleInputs(Yes) {
        const inputs = document.querySelectorAll('.warranty-container input');
        inputs.forEach(input => {
            input.disabled = !Yes;
        });
    }
</script>
<script src="https://unpkg.com/tis-utf8"></script>
@include('admin.components.scripts.modify')
@include('admin.components.product.tiny_textarea')

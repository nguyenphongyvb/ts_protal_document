<div class="modify_remote_board">
    @include('admin.components.contact.create_command')

    <form action="" method="post" enctype="multipart/form-data" class="modify_item_form" id="modify_item_form">
        <div class = "modify_item_field_group">
            <div id="image_present_box" class="image_present_box">
                @if($item->logo)
                    <img src="{{'/'.$imagesDir['standard'].'/'.$item->logo}}" alt="{{$item->name}}" id="logo_present">
                    <a href="javascript:void(0)" class="image_present_delete " id="logo_present_delete">Xóa</a>
                    <input type="checkbox" name="no_logo" id="no_logo" class="hidden" />
                @else
                    <img src="/assets/admin/images/no_photo.png" alt="no photo" id="logo_present">
                    <a href="javascript:void(0)" class="image_present_delete hidden " id="logo_present_delete">Xóa</a>
                @endif
            </div>
            <input type="file" name="logo" id="logo" accept="image/*" />
        </div>
        <div class = "modify_item_field_group">
            <div id="image_present_box" class="image_present_box">
                @if($item->sub_logo)
                    <img src="{{'/'.$imagesDir['standard'].'/'.$item->sub_logo}}" alt="{{$item->name}}" id="sub_logo_present">
                    <a href="javascript:void(0)" class="image_present_delete " id="sub_logo_present_delete">Xóa</a>
                    <input type="checkbox" name="no_sub_logo" id="no_sub_logo" class="hidden" />
                @else
                    <img src="/assets/admin/images/no_photo.png" alt="no photo" id="sub_logo_present">
                    <a href="javascript:void(0)" class="image_present_delete hidden " id="sub_logo_present_delete">Xóa</a>
                @endif
            </div>
            <input type="file" name="sub_logo" id="sub_logo" accept="image/*" />
        </div>

        <div class = "modify_item_field_group">
            <label for="title">Tên Công Ty (*)</label>
            <input class= "modify_item_input" type="text" name="name" id="name" placeholder="nhập tên..." value="{{$item->name}}">
        </div>

        <div class = "modify_item_field_group">
            <label for="slogan">Slogan</label>
            <input class= "modify_item_input" type="text" name="slogan" id="slogan" placeholder="nhập slogan..." value="{{$item->slogan}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="tin">Mã Số Thuế</label>
            <input class= "modify_item_input" type="text" name="tin" id="tin" placeholder="nhập mã số thuế..." value="{{$item->tin}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="email">Email</label>
            <input class= "modify_item_input" type="text" name="email" id="email" placeholder="nhập email..." value="{{$item->email}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="address">Địa Chỉ</label>
            <input class= "modify_item_input" type="text" name="address" id="address" placeholder="nhập địa chỉ..." value="{{$item->address}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="priceRegulations">Quy định giá web</label>
            <input class= "modify_item_input" type="text" name="priceRegulations" id="priceRegulations" placeholder="nhập quy định giá web..." value="{{$item->priceRegulations}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="sale_phone">Hot Line Kinh Doanh 1</label>
            <input class= "modify_item_input" type="text" name="sale_phone" id="sale_phone" placeholder="nhập điện thoại kinh doanh.1.." value="{{$item->sale_phone}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="sale_phone1">Hot Line Kinh Doanh 2 </label>
            <input class= "modify_item_input" type="text" name="sale_phone1" id="sale_phone1" placeholder="nhập điện thoại kinh doanh.2.." value="{{$item->sale_phone1}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="sale_phone2">Hot Line Kinh Doanh 3</label>
            <input class= "modify_item_input" type="text" name="sale_phone2" id="sale_phone2" placeholder="nhập điện thoại kinh doanh.3.." value="{{$item->sale_phone2}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="sale_phone3">Hot Line Kinh Doanh 4</label>
            <input class= "modify_item_input" type="text" name="sale_phone3" id="sale_phone3" placeholder="nhập điện thoại kinh doanh.4.." value="{{$item->sale_phone3}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="service_phone">Hot Line CSKH</label>
            <input class= "modify_item_input" type="text" name="service_phone" id="service_phone" placeholder="nhập điện thoại CSKH..." value="{{$item->service_phone}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="support_phone">Hỗ Trợ Kỹ Thuật</label>
            <input class= "modify_item_input" type="text" name="support_phone" id="support_phone" placeholder="nhập điện thoại hỗ trợ kỹ thuật..." value="{{$item->support_phone}}">
        </div>
        <div class = "modify_item_field_group">
            <label for="fanpage">FanPage</label>
            <input class= "modify_item_input" type="text" name="fanpage" id="fanpage" placeholder="nhập đường dẫn fanpage..." value="{{$item->fanpage}}">
        </div>

        <div class = "modify_item_field_group">
            <label for="package">Thông tin chi tiết</label>
            <textarea class="mytextarea" name="content" id="content" cols="30" rows="30">{{$item->content}}</textarea>
        </div>
    </form>
</div>
@include('admin.components.contact.modify')
@include('admin.components.scripts.tiny_textarea')

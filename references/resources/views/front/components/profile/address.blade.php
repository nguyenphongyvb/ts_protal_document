<section class="address_book_block">
    <div class="address_book_block_commands">
        <button type="button" class="address_book_block_command" id="add_new_addess">Thêm mới</button>
        <a href="{{route('front.payment.index')}}" class="address_book_block_command payment_order" id="payment_order">Trở về trang đặt hàng</a>
    </div>
    <div class="address_book_list" id="address_book_list">
        @foreach($addressBook as $destination)
            <div class="address_book" id="address_book_{{$destination->id}}">
                <div class="address_book_name" id="address_book_name_{{$destination->id}}"><b>Người nhận:</b> {{$destination->receiver_name}}</div>
                <div class="address_book_phone" id="address_book_phone_{{$destination->id}}"><b>Điện thoại:</b> {{$destination->receiver_phone}}</div>
                <div class="address_book_address" id="address_book_address_{{$destination->id}}"><b>Địa chỉ:</b> {{$destination->line_one}}, {{$destination->block->name}}, {{$destination->dictrict->name}}, {{$destination->city->name}}</div>

                @if($destination->type == 0)
                    <div class="address_book_type" id="address_book_type_{{$destination->id}}"><b>Loại:</b> Nhà riêng/chung cư</div>
                @else
                    <div class="address_book_type" id="address_book_type_{{$destination->id}}"><b>Loại:</b> Cơ quan/công ty</div>
                @endif

                @if($destination->default)
                    <button type="button" id="address_set_default_{{$destination->id}}" class="address_set_default is_default" data_id="{{$destination->id}}">Địa chỉ mặt định</button>
                @else
                    <button type="button" id="address_set_default_{{$destination->id}}" class="address_set_default" data_id="{{$destination->id}}">Chọn làm địa chỉ mặt định</button>
                @endif
                <span class="address_book_commands">
                    <button type="button" id="address_book_edit_{{$destination->id}}" class="book_command address_book_edit" data_id="{{$destination->id}}"></button>
                    <button type="button" id="address_book_delete_{{$destination->id}}" class="book_command address_book_delete" data_id="{{$destination->id}}"></button>
                </span>

            </div>
        @endforeach
    </div>
    <div class="prevent_transparent_layer prevent_transparent_layer_hidden" id="address_books_alert_create">
        <div class="announce_board announce address_books_create" id="address_books_create">
            <div class="announce_header">
                <span class="announce_close address_create_close"></span>
            </div>
            <h4 id="address_books_create_title"><b></b></h4>
            <form class="address_books_form" id="address_books_form">
                <div class="form-group">
                    <label for="receiver_name">Người nhận: </label>
                    <input type="text" id="receiver_name" name="receiver_name" class="form-control" placeholder="Họ và tên"/>
                </div>
                <div class="form-group">
                    <label for="receiver_phone">Điện thoại :</label>
                    <input type="text" id="receiver_phone" name="receiver_phone" class="form-control" placeholder="số điện thoại"/>
                </div>
                <div class="form-group">
                    <label for="id_city">Tỉnh/Thành Phố :</label>
                    <select class="form-control" name="id_city" id="id_city">
                    </select>
                </div>
                <div class="form-group">
                    <label for="id_dictrict">Quận/huyện :</label>
                    <select class="form-control" name="id_dictrict" id="id_dictrict">
                    </select>
                </div>
                <div class="form-group">
                    <label for="id_block">Phường/Xã : </label>
                    <select class="form-control" name="id_block" id="id_block">
                    </select>
                </div>

                <div class="form-group">
                    <label for="line_one">Số nhà, đường :</label>
                    <input type="text" id="line_one" name="line_one" class="form-control"/>
                </div>

                <div class="address_item_type_block" id="type">
                    <p>Loại địa điểm mà bạn chọn là gì?</p>
                    <div class="address_item_type_option">
                        <label for="type_home"><input type="radio" name="type" id="type_home" value="0" /> nhà riêng</label>
                        <label for="type_company"><input type="radio" name="type" id="type_company" value="1" /> cơ quan</label>

                    </div>
                </div>
                <div class="address_item_default_block">
                    <input type="checkbox" id="default" name="default"/>
                    <label for="default">
                        &nbsp&nbspchọn làm địa chỉ mặt định.
                    </label>
                </div>
                <button type="button" class="btn btn-primary address_item_submit" id="address_item_modify">Cập nhật</button>

                <button type="button" class="btn btn-primary address_item_submit" id="address_item_add">Thêm</button>
            </form>
        </div>
    </div>

</section>
<section class="prevent_transparent_layer prevent_transparent_layer_hidden" id="address_alert_board">
    <div class="announce_board">
        <div class="announce_header">
            <span class="announce_close address_alert_close"></span>
        </div>
        <div class="announce_message" id="address_alert_message">
            bạn có chắc chắn muốn xóa?
        </div>
        <div class="announce_command">
            <a href="javascript:void(0)" id="address_alert_delete_item">Đồng ý</a>
        </div>
    </div>
</section>
<script>
    cities = JSON.parse('{!!$cities!!}');
    dictricts = JSON.parse('{!!$dictricts!!}');
    blocks = JSON.parse('{!!$blocks!!}');

    document.addEventListener('DOMContentLoaded', function(){

        let citiesLength = cities.length;
        let dictrictsLength = dictricts.length;
        let blocksLength = blocks.length;


        let cityNode = "<option value=''>Chọn tỉnh / thành phố</option>";
        for(let i=0; i < citiesLength; i++){
            cityNode = cityNode + "<option value='"+cities[i].id+"'>"+cities[i].name+"</option>";
        }

        $("#id_city").html(cityNode);

        let dictrictFirstNode = "<option value=''>Chọn Quận/huyện</option>";
        let dictrictNode = dictrictFirstNode;
        $("#id_dictrict").html(dictrictNode);


        let blockFirstNode = "<option value=''>Chọn Phường/Xã :</option>";
        let blockNode = blockFirstNode;
        $("#id_block").html(blockNode);

        $("#id_city").on("change", function(){
            $("#id_dictrict").html(dictrictFirstNode);
            $("#id_block").html(blockFirstNode);

            let cityId = $(this).val();
            dictrictNode = dictrictFirstNode;
            for(let i=0; i < dictrictsLength; i++){
                if(cityId == dictricts[i].id_city)
                    dictrictNode = dictrictNode + "<option value='"+dictricts[i].id+"'>"+dictricts[i].name+"</option>";
            }
            $("#id_dictrict").html(dictrictNode);
        });

        $("#id_dictrict").on("change", function(){
            $("#id_block").html(blockFirstNode);

            let dictrictId = $(this).val();
            blockNode = blockFirstNode;
            for(let i=0; i < blocksLength; i++){
                if(dictrictId == blocks[i].id_dictrict)
                blockNode = blockNode + "<option value='"+blocks[i].id+"'>"+blocks[i].name+"</option>";
            }
            $("#id_block").html(blockNode);
        });

        $(".address_alert_close").each(function(){
            $(this).on('click',function(event){
                event.stopPropagation();
                $("#address_alert_board").hide();
            });
        });
        $(".address_create_close").each(function(){
            $(this).on('click',function(event){
                event.stopPropagation();
                resetAddAdressForm();
            });
        });
        $("#address_book_list").find(".address_book_delete").each(function(event){
            $(this).on('click', async function(event){
                event.stopPropagation();
                let idAddress = $(this).attr('data_id');

                $("#address_alert_delete_item").attr("data_id",idAddress);
                $("#address_alert_board").show();
            });
        });

        $("#address_alert_delete_item").on('click', function(event){
            preventEventLayer();
            event.stopPropagation();

            let idAddess = $(this).attr("data_id");

            $("#address_alert_board").hide();
            $("#address_alert_board").removeAttr("data_id");

            if(idAddess){
                let _token = "{{csrf_token()}}";
                let gate = "{{route('front.address.deleteitem')}}";

                let formData = new FormData();
                formData.append("_token", _token);
                formData.append("id", idAddess);
                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data:formData,
                    processData: false,
                    contentType: false,
                    success: function(data){
                        let dataObj = JSON.parse(data);
                        if(dataObj.state == "success"){
                            $("#address_book_" + dataObj.removedItem.id).remove();

                            if(dataObj.newDefault){
                                $("#address_set_default_" + dataObj.newDefault.id).addClass('is_default');
                                $("#address_set_default_" + dataObj.newDefault.id).html('Địa chỉ mặt định');
                            }
                        }
                        closePreventEventLayer();
                    }
                });
            }
        });

        $("#address_item_add").on("click", function(){

            preventEventLayer();

            $("#address_books_form").find(".form_alert").remove();

            let _token = "{{csrf_token()}}";

            let gate = "{{route('front.address.additem')}}";

            let formData = new FormData($("#address_books_form")[0]);
            formData.append("_token",_token);

            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:formData,
                processData: false,
                contentType: false,
                success: function(data){
                    var dataObj = JSON.parse(data);
                    if(dataObj.errors){
                        failedChange("Có lỗi sảy ra, vui lòng xem lại!");
                        $.each(dataObj.errors, function(key,value){
                            $("<div class='form_alert'>"+ value +"</div>").insertAfter("#"+key);
                        });

                    }
                    else{
                        successedChange("Đã lưu thành công!");
                        //reset form
                        resetAddAdressForm();

                        //NEW DOM
                        let address = `<div class="address_book" id="address_book_` + dataObj.newAddress.id + `">
                        <div class="address_book_name" id="address_book_name_` + dataObj.newAddress.id + `"><b>Người nhận:</b> ` + dataObj.newAddress.receiver_name + `</div>
                        <div class="address_book_phone" id="address_book_phone_` + dataObj.newAddress.id + `"><b>Điện thoại:</b> ` + dataObj.newAddress.receiver_phone + `</div>
                        <div class="address_book_address" id="address_book_address_` + dataObj.newAddress.id + `"><b>Địa chỉ:</b> ` + dataObj.newAddress.line_one + `, ` + dataObj.newAddress.block.name + `, ` + dataObj.newAddress.dictrict.name + `, ` + dataObj.newAddress.city.name;

                        if(dataObj.newAddress.type == 0)
                            address = address + `<div class="address_book_type" id="address_book_type_` + dataObj.newAddress.id + `"><b>Loại:</b> Nhà riêng/chung cư</div>`;
                        else
                            address = address + `<div class="address_book_type" id="address_book_type_` + dataObj.newAddress.id + `"><b>Loại:</b> Cơ quan/công ty</div>`;

                        if(dataObj.newAddress.default)
                            address = address + `<button type="button" id="address_set_default_` + dataObj.newAddress.id + `" class="address_set_default is_default" data_id="` + dataObj.newAddress.id + `">Địa chỉ mặt định</button>`;
                        else
                            address = address + `<button type="button" id="address_set_default_` + dataObj.newAddress.id + `" class="address_set_default" data_id="` + dataObj.newAddress.id + `">Chọn làm địa chỉ mặt định</button>`;

                        address = address + `<span class="address_book_commands">
                            <button type="button" id="address_book_edit_` + dataObj.newAddress.id + `" class="book_command address_book_edit" data_id="` + dataObj.newAddress.id + `"></button>
                            <button type="button" id="address_book_delete_` + dataObj.newAddress.id + `" class="book_command address_book_delete" data_id="` + dataObj.newAddress.id + `"></button>
                        </span>`;

                        address = address + `</div>`;

                        $("#address_book_list").append(address);
                        $("#address_book_delete_" + dataObj.newAddress.id).on('click', function(event){
                            event.stopPropagation();
                            let idAddress = $(this).attr('data_id');

                            $("#address_alert_delete_item").attr("data_id",idAddress);
                            $("#address_alert_board").show();
                        });

                        $("#address_set_default_" + dataObj.newAddress.id).on('click',function(event){
                            event.stopPropagation();
                            let idAddress = $(this).attr('data_id');

                            changeDefault(dataObj.newAddress.id);
                        })

                        //CHANGE DEFAULT
                        if(dataObj.oldDefaultAddress){
                            $("#address_set_default_" + dataObj.oldDefaultAddress.id).removeClass('is_default');
                            $("#address_set_default_" + dataObj.oldDefaultAddress.id).html('Chọn làm địa chỉ mặt định');
                        }

                    }
                    closePreventEventLayer();

                }
            });
        });
        $("#address_item_modify").on("click", function(){

            preventEventLayer();

            $("#address_books_form").find(".form_alert").remove();

            let addressId = $(this).attr("data_id");

            let _token = "{{csrf_token()}}";

            let gate = "{{route('front.address.modifyitem')}}";

            let formData = new FormData($("#address_books_form")[0]);
            formData.append("_token",_token);
            formData.append("id",addressId);

            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:formData,
                processData: false,
                contentType: false,
                success: function(data){
                    var dataObj = JSON.parse(data);
                    console.log(dataObj);
                    if(dataObj.errors){
                        failedChange("Có lỗi sảy ra, vui lòng xem lại!");
                        $.each(dataObj.errors, function(key,value){
                            $("<div class='form_alert'>"+ value +"</div>").insertAfter("#"+key);
                        });

                    }
                    else{
                        successedChange("Đã lưu thành công!");
                        //reset form
                        resetAddAdressForm();

                        //CHANGE DEFAULT
                        if(dataObj.oldDefaultAddress){
                            $("#address_set_default_" + dataObj.oldDefaultAddress.id).removeClass('is_default');
                            $("#address_set_default_" + dataObj.oldDefaultAddress.id).html('Chọn làm địa chỉ mặt định');
                        }
                        $("#address_book_name_" + dataObj.modifyAddress.id).html('<b>Người nhận:</b> ' + dataObj.modifyAddress.receiver_name);
                        $("#address_book_phone_" + dataObj.modifyAddress.id).html('<b>Điện thoại:</b> ' + dataObj.modifyAddress.receiver_phone);
                        $("#address_book_address_" + dataObj.modifyAddress.id).html('<b>Địa chỉ:</b> ' + dataObj.modifyAddress.line_one + ', ' + dataObj.modifyAddress.block.name + ', ' + dataObj.modifyAddress.dictrict.name + ', ' + dataObj.modifyAddress.city.name);

                        if(dataObj.modifyAddress.type == 0)
                            $("#address_book_type_" + dataObj.modifyAddress.id).html('<b>Loại:</b> Nhà riêng/chung cư');
                        else
                            $("#address_book_type_" + dataObj.modifyAddress.id).html('<b>Loại:</b> Cơ quan/công ty');

                        if(dataObj.modifyAddress.default){
                            $("#address_set_default_" + dataObj.modifyAddress.id).html('Địa chỉ mặt định');
                            if(!$("#address_set_default_" + dataObj.modifyAddress.id).hasClass('is_default')){
                                $("#address_set_default_" + dataObj.modifyAddress.id).addClass('is_default');
                            }
                        }
                    }
                    closePreventEventLayer();

                }
            });
        });
        $(".address_set_default").each(function(){
            $(this).on('click', function(event){
                event.stopPropagation();

                if(!$(this).hasClass('is_default')){
                    preventEventLayer();
                    let idAddess = $(this).attr("data_id");

                    if(idAddess){
                        changeDefault(idAddess);
                    }
                }
            });
        });
        $("#add_new_addess").on('click', function(event){

            //reset form
            $(':input','#address_books_form')
                                            .not(':button, :submit, :reset, :hidden',':radio')
                                            .val('')
                                            .prop('checked', false)
                                            .prop('selected', false);

            $("#address_books_create_title").html("Bạn có muốn thêm địa chỉ mới?");
            $("#address_books_alert_create").show();

            $("#address_item_modify").hide();
            $("#address_item_add").show();

            $("#address_item_add").html("Thêm");
        });

        $(".address_book_edit").each(function(){
            $(this).on('click', function(event){
                event.stopPropagation();
                preventEventLayer();

                let idAddress = $(this).attr("data_id");
                //reset form
                $(':input','#address_books_form')
                                                .not(':button, :submit, :reset, :hidden',':radio')
                                                .val('')
                                                .prop('checked', false)
                                                .prop('selected', false);

                $("#address_books_create_title").html("Bạn có muốn chỉnh sửa địa chỉ?");
                $("#address_books_alert_create").show();

                $("#address_item_modify").attr("data_id", idAddress);
                $("#address_item_modify").show();
                $("#address_item_add").hide();

                if(idAddress){
                    let _token = "{{csrf_token()}}";
                    let gate = "{{route('front.address.getitem')}}";

                    let formData = new FormData();
                    formData.append("_token", _token);
                    formData.append("id", idAddress);
                    $.ajax({
                        url: gate,
                        type: "post",
                        dataType: "text",
                        data:formData,
                        processData: false,
                        contentType: false,
                        success: async function(data){
                            let dataObj = JSON.parse(data);
                            if(dataObj.state == "success"){

                                $("#receiver_name").val(dataObj.item.receiver_name);
                                $("#receiver_phone").val(dataObj.item.receiver_phone);

                                await $("#id_city").val(dataObj.item.city.id).change();
                                await $("#id_dictrict").val(dataObj.item.dictrict.id).change();
                                await $("#id_block").val(dataObj.item.block.id).change();

                                $("#line_one").val(dataObj.item.line_one);

                                if(dataObj.item.type == 1)
                                    $("#type_company").prop("checked", true);
                                else if(dataObj.item.type == 0)
                                    $("#type_home").prop("checked", true);

                                if(dataObj.item.default == 1){
                                    $("#default").prop("checked", true);
                                    $("#default").attr("disabled", true);
                                }
                                else if(dataObj.item.default == 0){
                                    $("#default").prop("checked", false);
                                }

                                closePreventEventLayer();
                            }
                        },
                    });
                }

            });
        });

        function resetAddAdressForm(){
            $(':input','#address_books_form')
                                            .not(':button, :submit, :reset, :hidden, :radio')
                                            .val('')
                                            .prop('checked', false)
                                            .prop('selected', false);
            $("#address_books_create_title").html("");
            $("#address_books_alert_create").hide();
            $("#address_item_add").html("");
            $("#address_item_add").hide();
            $("#address_item_modify").hide();
            $("#default").removeAttr("disabled");
            $("#default").removeAttr("value");



        }

        function changeDefault(idAddess){
            let _token = "{{csrf_token()}}";
            let gate = "{{route('front.address.changedefault')}}";

            let formData = new FormData();
            formData.append("_token", _token);
            formData.append("id", idAddess);
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:formData,
                processData: false,
                contentType: false,
                success: function(data){
                    let dataObj = JSON.parse(data);
                    console.log(dataObj);
                    if(dataObj.state == "success"){
                        if(dataObj.newDefaultAddress){
                            $("#address_set_default_" + dataObj.newDefaultAddress.id).addClass('is_default');
                            $("#address_set_default_" + dataObj.newDefaultAddress.id).html('Địa chỉ mặt định');
                        }

                        //CHANGE DEFAULT
                        if(dataObj.oldDefaultAddress){
                            $("#address_set_default_" + dataObj.oldDefaultAddress.id).removeClass('is_default');
                            $("#address_set_default_" + dataObj.oldDefaultAddress.id).html('Chọn làm địa chỉ mặt định');
                        }
                        closePreventEventLayer();
                    }
                },
            });
        }

    });
</script>

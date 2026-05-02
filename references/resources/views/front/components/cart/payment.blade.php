<section class="payment_container">
    <div class="payment_block" id="payment_block">
        <div class="payment_info">
            @if (!$addressDefault)
                <div class="payment_table payment_destination" id="address_books_alert_create">
                    <div class="" id="address_books_alert_create">
                        <form class="address_books_form" id="address_books_form">
                            <div class="form-group">
                                <label for="receiver_name">Người nhận: </label>
                                <input type="text" id="receiver_name" name="receiver_name" class="form-control"
                                    placeholder="Họ và tên" />
                            </div>
                            <div class="form-group">
                                <label for="receiver_phone">Điện thoại :</label>
                                <input type="text" id="receiver_phone" name="receiver_phone" class="form-control"
                                    placeholder="số điện thoại" />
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
                                <input type="text" id="line_one" name="line_one" class="form-control" />
                            </div>

                            <div style="display: none" class="address_item_type_block" id="type">
                                <p>Loại địa điểm mà bạn chọn là gì?</p>
                                <div class="address_item_type_option">
                                    <label for="type_home"><input type="radio" name="type" id="type_home"
                                            value="0" checked /> nhà riêng</label>
                                    <label for="type_company"><input type="radio" name="type" id="type_company"
                                            value="1" /> cơ quan</label>

                                </div>
                            </div>
                            <div style="display: none" class="address_item_default_block">
                                <input type="checkbox" id="default" name="default" checked />
                                <label for="default">
                                    &nbsp&nbspchọn làm địa chỉ mặt định.
                                </label>
                            </div>
                            {{-- <button type="button" class="btn btn-primary address_item_submit"
                                id="address_item_add">Thêm</button> --}}
                        </form>
                    </div>
                </div>
                <div class="payment_table payment_bill_info">
                    <div class="payment_header">Thông tin hóa đơn</div>
                    <div class="payment_row payment_bill_row">
                        <div class="payment_row_label payment_bill_label">Tiền Hàng:</div>
                        <div class="payment_row_value payment_bill_value" id="payment_ship_totalamount"
                            data_totalamount="{{ $cart->totalAmount }}">
                            {{ number_format($cart->totalAmount, 0, ',', '.') }} VNĐ</div>
                    </div>
                    <div class="payment_row payment_bill_row">
                        <div class="payment_row_label payment_bill_label">Phí giao nhận:</div>
                        <div class="payment_row_value payment_bill_value" id="payment_ship_value">
                            0 VNĐ</div>
                    </div>
                    <div class="payment_row payment_bill_row total_bill">
                        <div class="payment_row_label payment_bill_label">Tổng Phí:</div>
                        <div class="payment_row_value payment_bill_value" id="payment_ship_total">
                            0 VNĐ
                        </div>
                    </div>
                </div>
            @else
                {{-- <div class="payment_table payment_destination" id="address_book_list">
                    <div class="payment_header">Địa chỉ giao hàng</div>
                    <div class="payment_row payment_destination_row">
                        <div class="payment_row_label payment_destination_label">Người nhận:</div>
                        <div class="payment_row_value payment_destination_value">{{ $addressDefault->receiver_name }}
                        </div>
                    </div>
                    <div class="payment_row payment_destination_row">
                        <div class="payment_row_label payment_destination_label">Số điện thoại:</div>
                        <div class="payment_row_value payment_destination_value">{{ $addressDefault->receiver_phone }}
                        </div>
                    </div>
                    <div class="payment_row payment_destination_row">
                        <div class="payment_row_label payment_destination_label">Địa chỉ:</div>
                        <div class="payment_row_value payment_destination_value">{{ $addressDefault->line_one }},
                            {{ $addressDefault->block->name }}, {{ $addressDefault->dictrict->name }},
                            {{ $addressDefault->city->name }} </div>
                    </div>
                    <div class="payment_row payment_destination_row">
                        <div class="payment_row_label payment_destination_label">Loại</div>
                        @if ($addressDefault->type == 0)
                            <div class="payment_row_value payment_destination_value">Nhà riêng/Chung cư</div>
                        @elseif($addressDefault->type == 1)
                            <div class="payment_row_value payment_destination_value">Cơ quan/Công ty</div>
                        @endif
                    </div>
                    <a class="address_book_edit" href="{{route('front.address.index')}}">Chỉnh sửa sổ địa chỉ</a>
                </div> --}}
                <div class="payment_table payment_destination" id="address_books_alert_create">
                    <div class="" id="address_books_alert_create">
                        <form class="address_books_form" id="address_books_form">
                            <div class="form-group">
                                <label for="receiver_name">Người nhận: </label>
                                <input type="text" id="receiver_name" name="receiver_name" class="form-control"
                                    placeholder="Họ và tên" value="{{ $addressDefault->receiver_name }}" />
                            </div>
                            <div class="form-group">
                                <label for="receiver_phone">Điện thoại :</label>
                                <input type="text" id="receiver_phone" name="receiver_phone" class="form-control"
                                    placeholder="số điện thoại" value="{{ $addressDefault->receiver_phone }}" />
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
                                <input type="text" id="line_one" name="line_one" class="form-control"
                                    value="{{ $addressDefault->line_one }}" />
                            </div>
                            @if (isset($addressBook))
                                {{-- <div class="form-group">
                                    <label for="id_city" id="name_label_support_address_book">Địa chỉ đã từng
                                        giao:</label>
                                    <select class="form-control" name="address_list_book" id="address_list_book">
                                        <option style="font-size: 10px;" value="null" id="address_list_book_fast_select">Lựa chọn nhanh
                                        </option>
                                        @foreach ($addressBook as $address)
                                            <option value="{{ $address->id }}" style="font-size: 10px;">
                                                {{ $address->receiver_name }}-{{ $address->block->name }}-{{ $address->line_one }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div> --}}
                            @endif


                            <div style="display: none" class="address_item_type_block" id="type">
                                <p>Loại địa điểm mà bạn chọn là gì?</p>
                                <div class="address_item_type_option">
                                    <label for="type_home"><input type="radio" name="type" id="type_home"
                                            value="0" checked /> nhà riêng</label>
                                    <label for="type_company"><input type="radio" name="type" id="type_company"
                                            value="1" /> cơ quan</label>
                                </div>
                            </div>
                            <div style="display: none" class="address_item_default_block">
                                <input type="checkbox" id="default" name="default" checked />
                                <label for="default">
                                    &nbsp&nbspchọn làm địa chỉ mặt định.
                                </label>
                            </div>
                            {{-- <button type="button" class="btn btn-primary address_item_submit"
                                id="address_item_add">Thêm</button> --}}
                        </form>
                    </div>
                </div>
                <div class="payment_table payment_bill_info">
                    <div class="payment_header">Thông tin hóa đơn</div>
                    <div class="payment_row payment_bill_row">
                        <div class="payment_row_label payment_bill_label">Tiền Hàng:</div>
                        <div class="payment_row_value payment_bill_value" id="payment_ship_totalamount"
                            data_totalamount="{{ $cart->totalAmount }}">
                            {{ number_format($cart->totalAmount, 0, ',', '.') }} VNĐ</div>
                    </div>
                    <div class="payment_row payment_bill_row">
                        <span class="payment_row_label payment_bill_label">Giảm bình luận:</span>
                        <span class="payment_row_value payment_bill_value"
                            data_totaldiscount="{{ $cart->totalDiscountComment }}"
                            id="cart_info_total_discount_value">
                            {{ number_format($cart->totalDiscountComment, 0, ',', '.') }} VNĐ
                        </span>
                    </div>
                    <div class="payment_row payment_bill_row">
                        <span class="payment_row_label payment_bill_label">Giảm nhóm hàng:</span>
                        <span class="payment_row_value payment_bill_value"
                            data_groupdiscount="{{ $cart->totalDiscountGroups }}"
                            id="cart_info_total_discount_group">
                            {{ number_format($cart->totalDiscountGroups, 0, ',', '.') }} VNĐ
                        </span>
                    </div>
                    <div class="payment_row payment_bill_row">
                        <span class="payment_row_label payment_bill_label">Tổng đơn hàng:</span>
                        <span class="payment_row_value payment_bill_value"
                            id="cart_info_total_amount_subtract_cmt_value">
                            {{ number_format($cart->totalAmount - $cart->totalDiscountComment - $cart->totalDiscountGroups, 0, ',', '.') }}
                            VNĐ
                        </span>
                    </div>
                    <div class="payment_row payment_bill_row">
                        <span class="payment_row_label payment_bill_label">Giảm theo đơn:</span>
                        <span class="payment_row_value payment_bill_value"
                            data_orderdiscount="{{ $cart->discountOrder }}" id="cart_info_order_discount_value">
                            {{ number_format($cart->discountOrder, 0, ',', '.') }} VNĐ
                        </span>
                    </div>
                    <div class="payment_row payment_bill_row">
                        <span class="payment_row_label payment_bill_label">Trừ chiết khấu:</span>
                        <span class="payment_row_value payment_bill_value"
                            id="cart_info_total_amount_subtract_cmt_value">
                            {{ number_format($cart->totalAmount - $cart->totalDiscountComment - $cart->totalDiscountGroups - $cart->discountOrder, 0, ',', '.') }}
                            VNĐ
                        </span>
                    </div>
                    <div class="payment_row payment_bill_row">
                        <div class="payment_row_label payment_bill_label">Phí giao nhận:</div>
                        <div class="payment_row_value payment_bill_value" id="payment_ship_value">
                        </div>
                    </div>
                    <div class="payment_row payment_bill_row total_bill">
                        <div class="payment_row_label payment_bill_label">Tổng Phí:</div>
                        <span class="payment_row_value payment_bill_value" id="payment_ship_total">
                        </span>
                    </div>
                </div>
            @endif
            <div class="payment_table payment_destination">
                <div class="payment_header">Đơn Vị Giao Nhận</div>
                @foreach ($deliverysUnits as $deli)
                    <div class="payment_row_label payment_bill_label payment_row payment_delivery_row">
                        <label>
                            <input type="radio" name="ship_method" data_ship_code="{{ $deli['code'] }}"
                                value="{{ $deli['price'] }}">
                            <img width="25px" height="25px" src="{{ $deli['linkImg'] }}"
                                alt="$deli['description']" />
                            {{ $deli['description'] }}
                        </label>
                        <span>{{ number_format($deli['price']) }} VNĐ</span>
                    </div>
                @endforeach
            </div>
            @if (!$addressDefault)
                <div style="color:red">Hãy nhập địa chỉ để có thể hoàn tất đơn hàng</div>
            @endif
            <div class="payment_info_commands">
                <a href="{{ route('front.order.index') }}" class="payment_command_button">Về Giỏ hàng</a>
                @if ($addressDefault)
                    <button class="payment_command_button payment_submit" id="payment_submit">Đặt Hàng</button>
                @else
                    <button class="payment_command_button payment_submit" id="payment_submit">Hoàn
                        tất</button>
                @endif
            </div>
        </div>

        <div class="payment_order">
            <div class="payment_header">Danh sách hàng hóa:</div>
            <div class="cart_block">
                <div class="cart_header" id="cart_header">
                    @if ($cart->totalProducts)
                        <div>Đơn hàng có <b><span class="cart_total_items">{{ $cart->totalItems }}</span> sản phẩm</b>
                            thuộc <b><span class="cart_total_products">{{ $cart->totalProducts }}</span> mặt hàng</b>.
                        </div>
                    @else
                        <div>Giỏ hàng trống</div>
                    @endif
                </div>
                @if ($cart->totalItems)
                    <div class="cart_details" id="cart_details">
                        @foreach ($cart->details as $product)
                            <div class="cart_item" id="cart_item_{{ $product->info->id }}">
                                <a class="cart_item_name"
                                    href="{{ route('front.product.detail', ['slug' => $product->info->slug]) }}">
                                    {{ $product->info->title }}
                                    @if (isset($product->info->attribute))
                                        &nbsp({{ $product->info->attribute->value }})</p>
                                    @endif
                                </a>
                                <div class="cart_item_image">
                                    @if ($product->info->image)
                                        <img src="$imagesProductDir['product']['thumb']" alt="{{ $product->image }}">
                                    @elseif($product->info->image_kiotviet)
                                        <img src="{{ $product->info->image_kiotviet }}" alt="{{ $product->title }}">
                                    @else
                                        <img src="/assets/admin/images/no_photo.png" alt="{{ $product->title }}">
                                    @endif
                                </div>

                                <div class="cart_item_attr cart_item_qty">
                                    <span class="cart_item_label">Số Lượng:</span>
                                    <span class="cart_item_value">
                                        {{ $product->qty }}
                                    </span>
                                </div>
                                <div class="cart_item_attr cart_item_unit">
                                    <span class="cart_item_label">Đơn Vị:</span>
                                    <span class="cart_item_value">
                                        @if (isset($product->info->units))
                                            &nbsp{{ $product->info->units['default']->unit }}
                                        @endif
                                    </span>
                                </div>
                                <div class="cart_item_attr cart_item_unit_price">
                                    <span class="cart_item_label">Giá:</span>
                                    <span class="cart_item_value">
                                        {{ number_format($product->info->targetedPrice, 0, ',', '.') }} VNĐ
                                    </span>
                                </div>
                                <div class="cart_item_attr cart_item_prices">
                                    <span class="cart_item_label">Thành Tiền:</span>
                                    <span class="cart_item_value" id="cart_item_prices_{{ $product->info->id }}">
                                        {{ number_format($product->info->priceProduct, 0, ',', '.') }} VNĐ
                                    </span>
                                </div>
                                <div class="cart_item_invetory" id="cart_item_invetory_{{ $product->info->id }}">
                                    @if (isset($product->info->inventories[11354]))
                                        @if ($product->info->inventories[11354]->on_hand >= $product->qty)
                                            <span class="cart_item_invetory_available">Kho Sẵn Có</span>
                                        @else
                                            <span class="cart_item_invetory_unavailable">Hàng không sẵn có</span>
                                        @endif
                                    @else
                                        <span class="cart_item_invetory_unavailable">Hàng không sẵn có</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
<section class="prevent_transparent_layer prevent_transparent_layer_hidden" id="payment_alert_board">
    <div class="announce_board announce">
        <div class="announce_header">
            <span class="announce_close payment_alert_close"></span>
        </div>
        <div class="announce_message" id="payment_alert_message">
        </div>
        <div class="announce_command">
            <a class="announce" href="{{ route('front.home') }}">Trang chủ</a>
            <a class="announce" href="{{ route('front.user.orders', ['email' => auth()->user()->email]) }}">Xem đơn
                hàng</a>
        </div>
    </div>
</section>
<script>
    cities = JSON.parse('{!! $cities !!}');
    dictricts = JSON.parse('{!! $dictricts !!}');
    blocks = JSON.parse('{!! $blocks !!}');

    document.addEventListener('DOMContentLoaded', function() {
        let totalAmount = $("#payment_ship_totalamount").attr('data_totalamount');
        let totalDiscountComment = $("#cart_info_total_discount_value").attr('data_totaldiscount');
        let orderDiscount = $("#cart_info_order_discount_value").attr('data_orderdiscount');
        let totalAmountInt = parseInt(totalAmount);
        let totalDiscountCommentInt = parseInt(totalDiscountComment);
        let orderDiscountInt = parseInt(orderDiscount);
        let discountGroup = $("#cart_info_total_discount_group").attr('data_groupdiscount');
        let discountGroupInt = parseInt(discountGroup);
        $('input[name="ship_method"]').on("change", function() {
            let selectedValue = $('input[name="ship_method"]:checked').val();
            $("#payment_ship_value").text(numberFormat(selectedValue, 0, ",", ".") + " VNĐ");
            let selectedValueInt = parseInt(selectedValue);
            let ship_method = $('input[name="ship_method"]').attr('data_ship_code');
            $("#payment_ship_total").text(numberFormat(((totalAmountInt - totalDiscountComment -
                    discountGroupInt) - orderDiscountInt) + selectedValueInt, 0, ",", ".") +
                " VNĐ");
        });
        $('input[name="ship_method"]').eq(0).trigger("click");
        $(".payment_alert_close").each(function() {
            $(this).on('click', function(event) {
                event.stopPropagation();
                $("#payment_alert_board").hide();
            });
        });

        $("#payment_submit").on('click', function() {
            if (!$('#line_one').val()) {
                alert("Vui lòng nhập tên đường, số nhà trước khi tiếp tục.");
                document.getElementById("line_one").focus();
                document.getElementById("payment_submit").disabled = false;
                document.getElementById("payment_submit").innerText = "Đặt Hàng";
                closePreventEventLayer();
                return;
            }

            preventEventLayer();
            $("#address_books_form").find(".form_alert").remove();

            let formData = new FormData();
            formData.append("_token", "{{ csrf_token() }}");
            formData.append("ship_method", $('input[name="ship_method"]:radio:checked').attr(
                "data_ship_code"));

            $.ajax({
                url: "{{ route('front.transaction.create') }}",
                type: "post",
                dataType: "text",
                data: formData,
                processData: false,
                contentType: false,
                success: function(data) {
                    initializeGoogleSurveyOptIn();
                    let dataObj = JSON.parse(data);
                    if (dataObj.errors) {
                        failedChange("Có lỗi sảy ra, vui lòng xem lại!");
                    } else {
                        successedChange("Đã lưu thành công!");
                        $("#payment_alert_message").html(
                            "<p>Giao dịch đã hoàn tất.</p><p>Chân thành cám ơn quý khách hàng.</p>"
                        );
                        $("#payment_alert_board").show();
                        $("#payment_block").html("");
                        setTimeout(() => {
                            window.location.href =
                                "{{ route('front.user.orders', ['email' => auth()->user()->email]) }}";
                        }, 4000);
                    }
                    closePreventEventLayer();
                }
            });
        });

        //payment form
        let citiesLength = cities.length;
        let dictrictsLength = dictricts.length;
        let blocksLength = blocks.length;
        let addressDefault = @json($addressDefault);

        let cityNode = "<option value=''>Chọn tỉnh / thành phố</option>";
        for (let i = 0; i < citiesLength; i++) {
            cityNode += addressDefault && cities[i].id == addressDefault.id_city ?
                `<option value='${cities[i].id}' selected>${cities[i].name}</option>` :
                `<option value='${cities[i].id}'>${cities[i].name}</option>`;
        }
        $("#id_city").html(cityNode);

        let dictrictFirstNode = "<option value=''>Chọn Quận/huyện</option>";
        let dictrictNode = dictrictFirstNode;
        $("#id_dictrict").html(dictrictNode);

        let blockFirstNode = "<option value=''>Chọn Phường/Xã :</option>";
        let blockNode = blockFirstNode;
        $("#id_block").html(blockNode);

        if (addressDefault) {
            let cityId = addressDefault.id_city;
            dictrictNode = dictrictFirstNode + dictricts
                .filter(dictrict => dictrict.id_city == cityId)
                .map(dictrict =>
                    `<option value='${dictrict.id}' ${dictrict.id == addressDefault.id_dictrict ? 'selected' : ''}>${dictrict.name}</option>`
                )
                .join('');
            $("#id_dictrict").html(dictrictNode);

            let dictrictId = addressDefault.id_dictrict;
            blockNode = blockFirstNode + blocks
                .filter(block => dictrictId == block.id_dictrict)
                .map(block =>
                    `<option value='${block.id}' ${block.id == addressDefault.id_block ? 'selected' : ''}>${block.name}</option>`
                )
                .join('');
            $("#id_block").html(blockNode);
        }

        $("#id_city").on("change", function() {
            $("#id_dictrict").html(dictrictFirstNode);
            $("#id_block").html(blockFirstNode);

            let cityId = $(this).val();
            dictrictNode = dictrictFirstNode;
            for (let i = 0; i < dictrictsLength; i++) {
                if (cityId == dictricts[i].id_city)
                    dictrictNode = dictrictNode + "<option value='" + dictricts[i].id + "'>" +
                    dictricts[i].name + "</option>";
            }
            $("#id_dictrict").html(dictrictNode);
        });

        $("#id_dictrict").on("change", function() {
            $("#id_block").html(blockFirstNode);

            let dictrictId = $(this).val();
            blockNode = blockFirstNode;
            for (let i = 0; i < blocksLength; i++) {
                if (dictrictId == blocks[i].id_dictrict)
                    blockNode = blockNode + "<option value='" + blocks[i].id + "'>" + blocks[i].name +
                    "</option>";
            }
            $("#id_block").html(blockNode);
        });

        $("#id_block").on("change", function() {
            if (addressDefault) {
                $('#line_one').val("");
            }
            $('#line_one').attr("placeholder", "vui lòng nhập tên đường, số nhà");
        });

        $("#address_list_book").on("change", function() {
            var idAddess = $(this).val();
            if (idAddess) {
                changeDefault(idAddess);
            }
        });

        let initialValue = '';
        $('#line_one').on('click', function() {
            initialValue = $(this).val().toLowerCase();
        });
        $('#receiver_name').on('click', function() {
            document.getElementById("payment_submit").disabled = false;
            document.getElementById("payment_submit").innerText = "Hoàn tất";
        });

        $('#line_one').on('keypress blur', function(e) {
            if (e.type === 'keypress' && e.which !== 13) return;

            let currentValue = $(this).val().toLowerCase();
            if (initialValue === currentValue) {
                return;
            }

            if (currentValue === "") {
                $(this).val("").attr("placeholder", "vui lòng nhập tên đường, số nhà");
                return;
            }

            if (confirm("Bạn có chắc chắn muốn đổi địa chỉ nhận thành: " + currentValue + "?")) {
                alert("Địa chỉ đã được thay đổi thành: " + currentValue);
                changeAddress();
            } else {
                alert("Thay đổi địa chỉ đã bị hủy.");
                if (addressDefault) {
                    $(this).val(addressDefault.line_one).attr("placeholder",
                        "vui lòng nhập tên đường, số nhà");
                }
            }
        });

        $("#address_list_book").on("change", function() {
            $("#address_list_book").find("option").prop("disabled", true);
            $("#name_label_support_address_book").text("Đang đổi địa chỉ");
        });

        function changeDefault(idAddess) {
            let _token = "{{ csrf_token() }}";
            let gate = "{{ route('front.address.changedefault') }}";

            let formData = new FormData();
            formData.append("_token", _token);
            formData.append("id", idAddess);
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data: formData,
                processData: false,
                contentType: false,
                success: function(data) {
                    let dataObj = JSON.parse(data);
                    console.log(dataObj);
                    if (dataObj.state == "success") {
                        document.getElementById("payment_submit").disabled = true;
                        document.getElementById("payment_submit").innerText = "Đang xử lý...";
                        window.location.reload();
                        closePreventEventLayer();

                    }
                },
            });
        }

        function changeAddress() {
            document.getElementById("payment_submit").disabled = true;
            document.getElementById("payment_submit").innerText = "Đang xử lý...";
            preventEventLayer();

            $("#address_books_form").find(".form_alert").remove();
            let _token = "{{ csrf_token() }}";
            let gate = "{{ route('front.address.additem') }}";
            let formData = new FormData($("#address_books_form")[0]);
            formData.append("_token", _token);

            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data: formData,
                processData: false,
                contentType: false,
                success: function(data) {
                    let dataObj = JSON.parse(data);
                    console.log(dataObj)
                    if (dataObj.errors) {
                        failedChange("Có lỗi sảy ra, vui lòng xem lại!");
                        $.each(dataObj.errors, function(key, value) {
                            $("<div class='form_alert'>" + value + "</div>").insertAfter(
                                "#" + key);
                        });

                    } else {
                        window.location.reload();

                    }
                    closePreventEventLayer();

                }
            });
        }
    });
</script>
<script src="https://apis.google.com/js/platform.js" async defer></script>
<script>
    function initializeGoogleSurveyOptIn() {
        window.gapi.load('surveyoptin', function() {
            window.gapi.surveyoptin.render({
                "merchant_id": "{{ $evaluate->merchant_id }}",
                "order_id": "{{ $evaluate->order_id }}",
                "email": "{{ $evaluate->email }}",
                "delivery_country": "{{ $evaluate->delivery_country }}",
                "estimated_delivery_date": "{{ $evaluate->estimated_delivery_date }}"
            });
        });
    }
</script>

<section class="cart_container">
    <div class="cart_block">
        <div class="cart_header" id="cart_header">
            @if ($cart->totalProducts)
                <div>Giỏ hàng của bạn đang có <b><span class="cart_total_items">{{ $cart->totalItems }}</span> sản
                        phẩm</b> thuộc <b><span class="cart_total_products">{{ $cart->totalProducts }}</span> mặt
                        hàng</b>.</div>
                <button type="button" class="cart_reset" id="cart_reset">Xóa hết sản phẩm trong giỏ hàng</button>
            @else
                <div>Giỏ hàng trống</div>
            @endif
        </div>
        @if ($cart->totalItems)
            <div class="cart_details" id="cart_details">
                @foreach ($cart->details as $key => $product)
                    <div class="cart_item"x id="cart_item_{{ $product->info->id }}">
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
                                <div class="product_order_qty_container">
                                    <div class="order_qty_block">
                                        <span class="order_minus_qty"></span>
                                        <input class="order_qty" id="cart_detail_{{ $product->info->id }}"
                                            type="text" value= "{{ $product->qty }}" />
                                        <span class="order_plus_qty"></span>
                                    </div>
                                </div>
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
                        <div class="cart_item_commands">
                            @if ($product->info->rate)
                                <b>Đã b.luận</b>
                            @else
                                <button type="button" class="order_comment" id="RateButton_{{ $product->info->id }}"
                                    product_id_data="{{ $product->info->id }}"
                                    data_targetPrice="{{ $product->info->targetedPrice }}"
                                    >Bình luận</button>
                            @endif
                            {{-- <button type="button" class="cart_item_modify_button"
                                data_id="{{ $product->info->id }}"></button> --}}
                            <button type="button" class="cart_item_delete_button"
                                data_id="{{ $product->info->id }}"></button>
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
            <div class="cart_info" id="cart_info">
                <div class="cart_info_total_amount">
                    <span class="cart_item_label">Tổng tiền hàng:</span>
                    <span class="cart_item_value" id="cart_info_total_amount_value">
                        {{ number_format($cart->totalAmount, 0, ',', '.') }} VNĐ
                    </span>
                </div>
                <div class="cart_info_total_amount">
                    <span class="cart_item_label">Chiết khấu theo bình luận:</span>
                    <span class="cart_item_value" id="cart_info_total_discount_value" data_totalDiscountComment ={{$cart->totalDiscountComment}} >
                        {{ number_format($cart->totalDiscountComment, 0, ',', '.') }} VNĐ
                    </span>
                </div>
                <div class="cart_info_total_amount">
                    <span class="cart_item_label">Chiết khấu theo nhóm hàng:</span>
                    <span class="cart_item_value" id="cart_info_total_discount_groups" data_totalDiscountGroups ={{$cart->totalDiscountGroups}} >
                        {{ number_format($cart->totalDiscountGroups, 0, ',', '.') }} VNĐ
                    </span>
                </div>
                <div class="cart_info_total_amount">
                    <span class="cart_item_label">Tổng tiền sau chiết khấu đơn vị:</span>
                    <span class="cart_item_value" id="cart_info_total_amount_subtract_cmt_value">
                        {{ number_format($cart->totalAmount - $cart->totalDiscountComment - $cart->totalDiscountGroups, 0, ',', '.') }} VNĐ
                    </span>
                </div>
                <div class="cart_info_total_amount">
                    <span class="cart_item_label">Chiết khấu đơn hàng:</span>
                    <span class="cart_item_value" id="cart_info_total_discount_order_value">
                        {{ number_format($cart->discountOrder, 0, ',', '.') }} VNĐ
                    </span>
                </div>
                <div class="cart_info_total_amount">
                    <span class="cart_item_label">Tổng hóa đơn:</span>
                    <span class="cart_item_value" id="cart_info_total_amount_subtractall_discount_value">
                        {{ number_format(($cart->totalAmount - $cart->totalDiscountComment - $cart->totalDiscountGroups) - $cart->discountOrder, 0, ',', '.') }} VNĐ
                    </span>
                </div>
            </div>
            <div class="cart_commands" id="cart_commands">
                <a href="{{ route('front.home') }}" class="cart_command_payment cart_command">Về Trang Chủ</a>
                <a href="{{ route('front.payment.index') }}" class="cart_command_payment cart_command">Tiếp Tục</a>
            </div>
        @endif
        @include('front.components.cart.product_rating_cart')

    </div>
</section>
<section class="prevent_transparent_layer prevent_transparent_layer_hidden cart_alert_close" id="cart_alert_board">
    <div class="announce_board">
        <div class="announce_header">
            <span class="announce_close cart_alert_close"></span>
        </div>
        <div class="announce_message" id="cart_alert_message">
            bạn có chắc chắn muốn xóa?
        </div>
        <div class="announce_command">
            <a href="javascript:void(0)" id="cart_alert_delete_item">Đồng ý</a>
        </div>
    </div>
</section>
<section class="prevent_transparent_layer prevent_transparent_layer_hidden cart_reset_alert_close"
    id="cart_alert_reset_board">
    <div class="announce_board">
        <div class="announce_header">
            <span class="announce_close cart_reset_alert_close"></span>
        </div>
        <div class="announce_message" id="cart_reset_alert_message">
            bạn có chắc chắn muốn xóa hết sản phẩm trong giỏ?
        </div>
        <div class="announce_command">
            <a href="javascript:void(0)" id="cart_reset_alert_item">Đồng ý</a>
        </div>
    </div>

</section>
<script>
    let productId;
    document.addEventListener('DOMContentLoaded', function() {
        $(".cart_alert_close").on('click', function(e) {
            e.stopPropagation();
            $("#cart_alert_board").hide();

        });
        $(".cart_reset_alert_close").on('click', function(e) {
            e.stopPropagation();
            $("#cart_alert_reset_board").hide();

        });
        $(".order_plus_qty, .order_minus_qty").each(function(e) {
            $(this).on("click", function(e) {
            e.stopPropagation();
            preventEventLayer();

            let idProduct = $(this).closest('.cart_item').find('.order_qty').attr("id").replace("cart_detail_", "");
            let qtyInput = $("#cart_detail_" + idProduct);
            let currentQty = parseInt(qtyInput.val());

            if ($(this).hasClass("order_plus_qty")) {
                qtyInput.val(currentQty + 1);
            } else if ($(this).hasClass("order_minus_qty") && currentQty > 1) {
                qtyInput.val(currentQty - 1);
            }

            let qty = qtyInput.val();

            let _token = "{{ csrf_token() }}";
            let gate = "{{ route('front.order.modifyitem') }}";

            let formData = new FormData();
            formData.append("_token", _token);
            formData.append("id", idProduct);
            formData.append("qty", qty);
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data: formData,
                processData: false,
                contentType: false,
                success: function(data) {
                let dataObj = JSON.parse(data);
                if (dataObj.state == "success") {
                    $(".cart_total_items").each(function() {
                    $(this).html(dataObj.cart.totalItems);
                    });

                    $("#cart_info_total_amount_value").html(numberFormat(
                        dataObj.cart.totalAmount, 0, ",", ".") +
                    " VNĐ");
                    $("#cart_info_total_discount_value").html(numberFormat(
                        dataObj.cart.totalDiscountComment, 0, ",",
                        ".") +
                    " VNĐ");

                    $("#cart_info_total_discount_groups").html(numberFormat(
                        dataObj.cart.totalDiscountGroups, 0, ",",
                        ".") +
                    " VNĐ");

                    $("#cart_info_total_amount_subtract_cmt_value").html(numberFormat(
                    dataObj.cart.totalAmount - dataObj.cart.totalDiscountComment - dataObj.cart.totalDiscountGroups, 0, ",",
                        ".") +
                    " VNĐ");
                    $("#cart_info_total_discount_order_value").html(numberFormat(
                    dataObj.cart.discountOrder, 0, ",",
                        ".") +
                    " VNĐ");
                    $("#cart_info_total_amount_subtractall_discount_value").html(numberFormat(
                    (dataObj.cart.totalAmount - dataObj.cart.totalDiscountComment - dataObj.cart.totalDiscountGroups) - dataObj.cart.discountOrder, 0, ",",
                        ".") +
                    " VNĐ");


                    if (dataObj.modifyItem.info.inventories[11354] && (
                        parseInt(dataObj.modifyItem.qty) <= parseInt(
                        dataObj.modifyItem.info.inventories[11354]
                        .on_hand))) {
                    $("#cart_item_invetory_" + dataObj.modifyItem.info
                        .id).html(
                        '<span class="cart_item_invetory_available">Kho Sẵn Có</span>'
                    );
                    } else {
                    $("#cart_item_invetory_" + dataObj.modifyItem.info
                        .id).html(
                        '<span class="cart_item_invetory_unavailable">Hàng không sẵn có</span>'
                    );
                    }
                    $("#cart_item_prices_" + dataObj.modifyItem.info.id)
                    .html(numberFormat(dataObj.modifyItem.info
                        .priceProduct, 0, ",", ".") + " VNĐ");
                    $("#cart_detail_" + dataObj.modifyItem.info.id).val(
                    dataObj.modifyItem.qty);

                    closePreventEventLayer();

                }
                }
            });
            });
        });

        $("#cart_details").find('.cart_item_delete_button').each(function(e) {
            $(this).on("click", function(e) {
                e.stopPropagation();

                let idProduct = $(this).attr("data_id");

                $("#cart_alert_delete_item").attr("data_id", idProduct);
                $("#cart_alert_board").show();

            });
        });
        $("#cart_alert_delete_item").on("click", function(e) {
            preventEventLayer();
            e.stopPropagation();

            let idProduct = $(this).attr("data_id");

            $("#cart_alert_board").hide();
            $("#cart_alert_board").removeAttr("data_id");

            if (idProduct) {
                let _token = "{{ csrf_token() }}";
                let gate = "{{ route('front.order.deleteitem') }}";

                let formData = new FormData();
                formData.append("_token", _token);
                formData.append("id", idProduct);
                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(data) {
                        let dataObj = JSON.parse(data);
                        if (dataObj.state == "success") {

                            $(".cart_total_items").each(function() {
                                $(this).html(dataObj.cart.totalItems);
                            });
                            if (dataObj.cart.totalItems) {
                                $(".cart_total_products").each(function() {
                                    $(this).html(dataObj.cart.totalProducts);
                                });

                                $("#cart_item_" + dataObj.removedItem.id).remove();

                                $("#cart_info_total_amount_value").html(numberFormat(
                                    dataObj.cart.totalAmount, 0, ",", ".") +
                                " VNĐ");
                            $("#cart_info_total_discount_value").html(numberFormat(
                                    dataObj.cart.totalDiscountComment, 0, ",",
                                    ".") +
                                " VNĐ");
                            $("#cart_info_total_discount_groups").html(numberFormat(
                                    dataObj.cart.totalDiscountGroups, 0, ",",
                                    ".") +
                            " VNĐ");
                            $("#cart_info_total_amount_subtract_cmt_value").html(numberFormat(
                                dataObj.cart.totalAmount - dataObj.cart.totalDiscountComment - dataObj.cart.totalDiscountGroups, 0, ",",
                                    ".") +
                                " VNĐ");
                            $("#cart_info_total_discount_order_value").html(numberFormat(
                                dataObj.cart.discountOrder, 0, ",",
                                    ".") +
                                " VNĐ");
                            $("#cart_info_total_amount_subtractall_discount_value").html(numberFormat(
                                (dataObj.cart.totalAmount - dataObj.cart.totalDiscountComment - dataObj.cart.totalDiscountGroups) - dataObj.cart.discountOrder, 0, ",",
                                    ".") +
                                " VNĐ");

                                closePreventEventLayer();

                            } else {
                                $("#cart_details").remove();
                                $("#cart_info").remove();
                                $("#cart_commands").remove();

                                $("#cart_header").html("<div>Giỏ hàng trống</div>");
                                $(".cart_total_items").each(function() {
                                    $(this).html("");
                                });

                                closePreventEventLayer();
                            }

                        }
                    }
                });
            }
        });

        $("#cart_reset").on("click", function(e) {
            e.stopPropagation();
            $("#cart_alert_reset_board").show();
        });

        $("#cart_reset_alert_item").on("click", function(e) {
            preventEventLayer();
            e.stopPropagation();

            $("#cart_alert_reset_board").hide();

            let _token = "{{ csrf_token() }}";
            let gate = "{{ route('front.order.resetcart') }}";

            let formData = new FormData();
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
                    console.log(dataObj);
                    if (dataObj.state == "success") {

                        $("#cart_details").remove();
                        $("#cart_info").remove();
                        $("#cart_commands").remove();

                        $("#cart_header").html("<div>Giỏ hàng trống</div>");
                        $(".cart_total_items").each(function() {
                            $(this).html("");
                        });

                        closePreventEventLayer();

                    }
                }
            });
        });
    });
</script>

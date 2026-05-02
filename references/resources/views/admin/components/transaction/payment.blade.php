<section class="payment_container">
    <div class="payment_block fullline" id="payment_block">
        <div class="payment_info">
            <div class="payment_table payment_destination">
                <div class="payment_header">
                    Tình Trạng ({{ $transaction->state->name }})
                </div>

                <div class="payment_header">Địa chỉ giao hàng</div>
                <div class="payment_row payment_destination_row">
                    <div class="payment_row_label payment_destination_label">Người nhận:</div>
                    <div class="payment_row_value payment_destination_value">{{ $transaction->receiver_name }}</div>
                </div>
                <div class="payment_row payment_destination_row">
                    <div class="payment_row_label payment_destination_label">Số điện thoại:</div>
                    <div class="payment_row_value payment_destination_value">{{ $transaction->receiver_phone }}</div>
                </div>
                <div class="payment_row payment_destination_row">
                    <div class="payment_row_label payment_destination_label">Địa chỉ:</div>
                    <div class="payment_row_value payment_destination_value">{{ $transaction->destination_line_one }},
                        {{ $transaction->destination_block }}, {{ $transaction->destination_dictrict }},
                        {{ $transaction->destination_city }} </div>
                </div>
                <div class="payment_row payment_destination_row">
                    <div class="payment_row_label payment_destination_label">Loại</div>
                    @if ($transaction->destination_type == 0)
                        <div class="payment_row_value payment_destination_value">Nhà riêng/Chung cư</div>
                    @elseif($transaction->destination_type == 1)
                        <div class="payment_row_value payment_destination_value">Cơ quan/Công ty</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="payment_order">
            <div class="payment_header">Danh sách hàng hóa:</div>
            <div class="cart_block">
                <div class="cart_header" id="cart_header">
                    @if ($transaction->order->totalProducts)
                        <div>Đơn hàng có <b><span class="cart_total_items"
                                    id="cart_total_items">{{ $transaction->order->totalItems }}</span> sản phẩm</b>
                            thuộc <b><span class="cart_total_products"
                                    id="cart_total_products">{{ $transaction->order->totalProducts }}</span> mặt
                                hàng</b>.</div>
                    @else
                        <div>Giỏ hàng trống</div>
                    @endif
                </div>
                @if ($transaction->order->totalItems)
                    <div class="cart_details" id="cart_details">
                        @foreach ($transaction->order->details as $product)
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
                                        <div class="product_order_qty_container">
                                            <div class="order_qty_block">
                                                @if ($transaction->state->code == 1)
                                                    <span class="order_minus_qty"></span>
                                                    <input class="order_qty" id="cart_detail_{{ $product->info->id }}"
                                                        type="text" value= "{{ $product->qty }}" />
                                                    <span class="order_plus_qty"></span>
                                                @else
                                                    {{ $product->qty }}
                                                @endif
                                            </div>
                                        </div>
                                    </span>
                                </div>
                                <div class="cart_item_attr cart_item_unit">
                                    <span class="cart_item_label">Đơn Vị:</span>
                                    <span class="cart_item_value">
                                        @if (isset($product->unit))
                                            &nbsp{{ $product->unit }}
                                        @endif
                                    </span>
                                </div>
                                <div class="cart_item_attr cart_item_unit_price">
                                    <span class="cart_item_label">Giá:</span>
                                    <span class="cart_item_value">
                                        @if ($transaction->state->code == 1)
                                            <input class="order_prices cart_detail_price_show"
                                                data_label="cart_detail_price_{{ $product->info->id }}"
                                                id="cart_detail_price_{{ $product->info->id }}_show" type="text"
                                                value= "{{ number_format($product->price, 0, ',', '.') }}" />
                                            <input class= "modify_item_input" type="hidden"
                                                name="cart_detail_price_{{ $product->info->id }}"
                                                id="cart_detail_price_{{ $product->info->id }}"
                                                value= "{{ $product->price }}" />
                                        @else
                                            {{ number_format($product->price, 0, ',', '.') }}
                                        @endif
                                    </span>
                                </div>
                                <div class="cart_item_attr cart_item_prices">
                                    <span class="cart_item_label">Thành Tiền:</span>
                                    <span class="cart_item_value" id="cart_item_prices_{{ $product->info->id }}">
                                        {{ number_format($product->price * $product->qty, 0, ',', '.') }} VNĐ
                                    </span>
                                    <span class="cart_item_label">Giảm Cmt:</span>
                                    <span class="cart_item_value" id="cart_item_discounts_{{ $product->info->id }}">
                                        {{ number_format($product->item_discount, 0, ',', '.') }} VNĐ
                                    </span>
                                </div>
                                @if ($transaction->state->code == 1)
                                    <div class="cart_item_commands">
                                        <button type="button" class="cart_item_modify_button"
                                            data_id="{{ $product->info->id }}"></button>
                                        <button type="button" class="cart_item_delete_button"
                                            data_id="{{ $product->info->id }}"></button>
                                    </div>
                                @endif
                                <div class="cart_item_invetory" id="cart_item_invetory_{{ $product->info->id }}">
                                    @if (isset($product->info->inventories))
                                        @if (isset($product->info->inventories[11354]->on_hand))
                                            @if ($product->info->inventories[11354]->on_hand >= $product->qty)
                                                <span class="cart_item_invetory_available">Kho Sẵn Có</span>
                                            @else
                                                <span class="cart_item_invetory_unavailable">Hàng không sẵn có</span>
                                            @endif
                                        @else
                                            <span class="cart_item_invetory_unavailable">Hàng ngừng kinh doanh</span>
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
        <div class="payment_info">
            <div class="payment_table payment_bill_info">
                <div class="payment_header">Thông tin hóa đơn</div>

                <div class="payment_row payment_bill_row">
                    <div class="payment_row_label payment_bill_label">Tiền Hàng:</div>
                    <div class="payment_row_value payment_bill_value" id="cart_info_total_amount_value"
                        data_total_amount="{{ $transaction->total_amount }}">
                        {{ number_format($transaction->totalAmount, 0, ',', '.') }} VNĐ</div>

                    <div class="payment_row_label payment_bill_label">Giảm bình luận:</div>
                    <div class="payment_row_value payment_bill_value" id="cart_info_total_discountCmt_value"
                        data_discount_amount="{{ $transaction->orderDiscountCmt }}">
                        {{ number_format($transaction->orderDiscountCmt, 0, ',', '.') }} VNĐ</div>
                    <div class="payment_row_label payment_bill_label">Giảm theo nhóm:</div>
                    <div class="payment_row_value payment_bill_value" id="cart_info_total_discountGroup_value"
                        data_discount_amount="{{ $transaction->groupDiscount }}">
                        {{ number_format($transaction->groupDiscount, 0, ',', '.') }} VNĐ</div>
                    <div class="payment_row_label payment_bill_label">Tổng Đơn Hàng: </div>
                    <div class="payment_row_value payment_bill_value" id="cart_info_total_order_value"
                        data_total_amount="{{ $transaction->totalAmount - $transaction->orderDiscountCmt - $transaction->groupDiscount }}">
                        {{ number_format($transaction->totalAmount - $transaction->orderDiscountCmt - $transaction->groupDiscount, 0, ',', '.') }}
                        VNĐ</div>

                    <div class="payment_row_label payment_bill_label">Giảm Theo đơn:</div>
                    <div class="payment_row_value payment_bill_value" id="cart_info_orderdiscount_value"
                        data_orderdiscount_amount="{{ $transaction->order_discount }}">
                        {{ number_format($transaction->order_discount, 0, ',', '.') }} VNĐ</div>
                    <div class="payment_row_label payment_bill_label">Tổng Phí: </div>
                    <div class="payment_row_value payment_bill_value"
                        id="cart_info_total_amount_subtract_discount_value"
                        data_totalAll_amount="{{ $transaction->totalAmount - $transaction->orderDiscountCmt - $transaction->groupDiscount - $transaction->order_discount }}">
                        {{ number_format($transaction->totalAmount - $transaction->orderDiscountCmt - $transaction->groupDiscount - $transaction->order_discount, 0, ',', '.') }}
                        VNĐ</div>
                </div>
                <div class="payment_row payment_bill_row">
                    <div class="payment_row_label payment_bill_label">Phương Thức Giao Nhận</div>
                    @if ($transaction->state->code != 1)
                        <div class="payment_row_value payment_bill_value" id="cart_info_total_amount_value"
                            data_total_amount="{{ $transaction->total_amount }}">
                            {{ $transaction->delivery_unit_code }}</div>
                    @endif

                </div>
            </div>
            {{-- lựa chọn đơn vị giao nhận --}}
            @if ($transaction->state->code == 1)
                <div class="payment_table payment_destination">
                    <div class="payment_header">Đơn Vị Giao Nhận</div>
                    @foreach ($shipMethods as $mt)
                        <div class="payment_row_label payment_bill_label payment_row payment_delivery_row">
                            <label>
                                @if ($mt->code != 'VTPOST')
                                    @if ($mt->code == $transaction->delivery_unit_code)
                                        <input type="radio" name="ship_method" value="{{ $mt->code }}"
                                            data_fee = "{{ $deliFees[$mt->code] }}" checked />
                                    @else
                                        <input type="radio" name="ship_method" value="{{ $mt->code }}"
                                            data_fee = "{{ $deliFees[$mt->code] }}" />
                                    @endif
                                @endif
                                {{ $mt->code }}
                            </label>
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="payment_row payment_bill_row">
                <div class="payment_row_label payment_bill_label">Phí giao nhận:</div>
                <div class="payment_row_value payment_bill_value" id="cart_info_ship_cost">
                    {{ number_format($transaction->ship_cost, 0, ',', '.') }} VNĐ</div>
            </div>
            <div class="payment_row payment_bill_row total_bill">
                <div class="payment_row_label payment_bill_label">Tổng Phí:</div>
                <div class="payment_row_value payment_bill_value" id="cart_info_total_bill">
                    {{ number_format($transaction->total_amount - $transaction->orderDiscountCmt - $transaction->groupDiscount - $transaction->order_discount + $transaction->ship_cost, 0, ',', '.') }}
                    VNĐ
                </div>
            </div>
        </div>

        <div class="payment_info_commands">
            @if ($transaction->state->code == 1)
                <button class="payment_command_button payment_submit color_success" id="transaction_verified">Xác
                    Nhận Đơn Hàng</button>
            @endif
            @if ($transaction->state->code != 9)
                <button class="payment_command_button payment_submit color_alert" id="transaction_cancel">Hủy Đơn
                    Hàng</button>
            @endif
        </div>

    </div>
    </div>
</section>
<script>
    $('input[name="ship_method"]').on('change', function() {
        preventEventLayer();
        let selectedFee = parseInt($(this).attr('data_fee'));
        let productItemPrice = parseInt($("#cart_info_total_amount_value").attr('data_total_amount'));
        let totalDiscountCmt = parseInt($("#cart_info_total_discountCmt_value").attr('data_discount_amount'));
        let totalDiscountGroup = parseInt($("#cart_info_total_discountGroup_value").attr(
            'data_discount_amount'));
        let orderDiscount = parseInt($("#cart_info_orderdiscount_value").attr('data_orderdiscount_amount'));
        let sumPrice = (productItemPrice - totalDiscountCmt - totalDiscountGroup - orderDiscount) + selectedFee;

        $("#cart_info_ship_cost").text(numberFormat(selectedFee, 0, ",", ".") + " VNĐ");
        $("#cart_info_total_bill").text(numberFormat(sumPrice, 0, ",", ".") + " VNĐ");

        let transactionId = "{{ $transaction->id }}";
        let _token = "{{ csrf_token() }}";
        let gate = "{{ route('admin.transaction.shipmethod.change') }}";
        let shipMethod = $(this).val();
        let shipFee = selectedFee;

        formData = new FormData();

        formData.append("_token", _token);
        formData.append("transactionId", transactionId);
        formData.append("deliveryMethod", shipMethod);
        formData.append("deliveryFee", shipFee);

        $.ajax({
            url: gate,
            type: "post",
            dataType: "text",
            data: formData,
            processData: false,
            contentType: false,
            success: function(data) {
                var dataObj = JSON.parse(data);
                if (dataObj.errors) {
                    failedChange("Có lỗi sảy ra, vui lòng xem lại!");

                }
                closePreventEventLayer();
            }
        });
    });
</script>

@if ($transaction->state->code != 9)
    @if ($transaction->state->code == 1)
        <section class="prevent_transparent_layer prevent_transparent_layer_hidden cart_alert_close"
            id="cart_alert_board">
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
        <script>
            $(".order_minus_qty").on('click', function(e) {
                e.stopPropagation();
                let qtyNode = $(this).parent().children('.order_qty').eq(0);
                let qty = qtyNode.val();
                if (qty > 1) {
                    qty--;
                }

                qtyNode.val(qty);

            });
            $(".order_plus_qty").on('click', function(e) {
                e.stopPropagation();
                let qtyNode = $(this).parent().children('.order_qty').eq(0);
                let qty = qtyNode.val();

                qty++;

                qtyNode.val(qty);

            });
            $(".payment_alert_close").each(function() {
                $(this).on('click', function(event) {
                    event.stopPropagation();
                    $("#payment_alert_board").hide();
                });
            });

            $("#transaction_verified").on('click', function() {
                preventEventLayer();
                let transactionId = "{{ $transaction->id }}";
                let _token = "{{ csrf_token() }}";
                let gate = "{{ route('admin.transaction.verify') }}";
                formData = new FormData();
                formData.append("_token", _token);
                formData.append("transactionId", transactionId);
                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(data) {
                        var dataObj = JSON.parse(data);
                        if (dataObj.errors) {
                            failedChange("Có lỗi sảy ra, vui lòng xem lại!");

                        } else {
                            successedChange("Đã xác nhận đơn hàng thành công!");
                            $("#payment_alert_message").html("<p>Đã xác nhận đơn hàng thành công!</p>");
                            $("#payment_alert_board").show();

                            setTimeout(() => {
                                location.reload();
                            }, 2000);
                        }
                        closePreventEventLayer();

                    }
                });

            });
        </script>
        <script>
            $(".cart_detail_price_show").each(function() {
                $(this).on('keyup', function() {
                    var show = $(this).attr('id');
                    var hide = $(this).attr('data_label');
                    number_format_input(show, hide, 0, 0);
                })
            })

            $(".cart_alert_close").on('click', function(e) {
                e.stopPropagation();
                $("#cart_alert_board").hide();

            });

            $("#cart_details").find('.cart_item_modify_button').each(function(e) {

                $(this).on("click", function(e) {
                    e.stopPropagation();
                    preventEventLayer();
                    let selectedShipMethod = $('input[name=ship_method]:checked').val();
                    let selectedFee = parseInt($(this).attr('data_fee'));

                    let transactionId = "{{ $transaction->id }}";

                    let productId = $(this).attr("data_id");

                    let qty = $("#cart_detail_" + productId).val();
                    let price = $("#cart_detail_price_" + productId).val();

                    let _token = "{{ csrf_token() }}";
                    let gate = "{{ route('admin.transaction.item.modify') }}";

                    let formData = new FormData();
                    formData.append("_token", _token);
                    formData.append("transactionId", transactionId);
                    formData.append("productId", productId);
                    formData.append("qty", qty);
                    formData.append("price", price);
                    formData.append("selectedShipMethod", selectedShipMethod);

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
                                $("#cart_info_total_amount_value").html(numberFormat(dataObj
                                    .transaction.totalAmount, 0, ",", ".") + " VNĐ");
                                $("#cart_info_total_amount_value").attr('data_total_amount', dataObj
                                    .transaction.totalAmount);
                                $("input[name='ship_method']").each(function() {
                                    $(this).attr('data_fee', dataObj.shipFees[$(this).attr(
                                        'value')]);
                                });
                                $("#cart_info_ship_cost").html(numberFormat(dataObj
                                    .selectedShipCost, 0, ",", ".") + " VNĐ");
                                $("#cart_info_orderdiscount_value").html(numberFormat(dataObj
                                    .orderDiscount, 0, ",", ".") + " VNĐ");
                                $("#cart_info_total_order_value").html(numberFormat(dataObj
                                    .transaction
                                    .totalAmount - dataObj.orderDiscountCmt - dataObj
                                    .groupDiscount, 0, ",", ".") + " VNĐ");
                                $("#cart_info_total_bill").html(numberFormat((dataObj.transaction
                                    .totalAmount - dataObj.orderDiscountCmt - dataObj
                                    .groupDiscount - dataObj.orderDiscount + dataObj
                                    .selectedShipCost), 0, ",", ".") + " VNĐ");
                                $("#cart_info_total_amount_subtract_discount_value").html(
                                    numberFormat(((dataObj.transaction
                                            .totalAmount - dataObj.orderDiscountCmt -
                                            dataObj.groupDiscount) - dataObj.orderDiscount), 0,
                                        ",", ".") + " VNĐ");
                                $("#cart_info_total_discount_value").html(numberFormat(dataObj
                                    .transaction.order_discount, 0,
                                    ",", ".") + " VNĐ");
                                $("#cart_info_total_discount_value").attr('data_discount_amount',
                                    dataObj.transaction.order_discount);

                                if (dataObj.modifyItem.info.inventories && (parseInt(dataObj
                                        .modifyItem.qty) <= parseInt(dataObj.modifyItem.info
                                        .inventories[11354].on_hand))) {
                                    $("#cart_item_invetory_" + dataObj.modifyItem.info.id).html(
                                        '<span class="cart_item_invetory_available">Kho Sẵn Có</span>'
                                    );
                                } else {
                                    $("#cart_item_invetory_" + dataObj.modifyItem.info.id).html(
                                        '<span class="cart_item_invetory_unavailable">Hàng không sẵn có</span>'
                                    );
                                }
                                $("#cart_item_prices_" + dataObj.modifyItem.info.id).html(
                                    numberFormat((parseInt(dataObj.modifyItem.qty) * parseInt(
                                        dataObj.modifyItem.price)), 0, ",", ".") + " VNĐ");
                                $("#cart_item_discounts_" + dataObj.modifyItem.info.id).html(
                                    numberFormat((parseInt(
                                        dataObj.modifyItem.item_discount)), 0, ",", ".") +
                                    " VNĐ");
                                $("#cart_detail_" + dataObj.modifyItem.info.id).val(dataObj
                                    .modifyItem.qty);
                                $('#cart_total_items').html(dataObj.transaction.order.totalItems);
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
                    $("#cart_alert_delete_item").attr("data_product_id", idProduct);
                    $("#cart_alert_delete_item").attr("data_transaction_id", "{{ $transaction->id }}");
                    $("#cart_alert_board").show();

                });
            });
            $("#cart_alert_delete_item").on("click", function(e) {
                preventEventLayer();
                e.stopPropagation();
                let selectedShipMethod = $('input[name=ship_method]:checked').val();
                let selectedFee = parseInt($(this).attr('data_fee'));
                let productId = $(this).attr("data_product_id");
                let transactionId = $(this).attr("data_transaction_id");

                $("#cart_alert_board").hide();
                $("#cart_alert_board").removeAttr("data_product_id");
                $("#cart_alert_board").removeAttr("data_transaction_id");


                if (productId) {
                    let _token = "{{ csrf_token() }}";
                    let gate = "{{ route('admin.transaction.item.delete') }}";
                    let formData = new FormData();
                    formData.append("_token", _token);
                    formData.append("productId", productId);
                    formData.append("transactionId", transactionId);
                    formData.append("selectedShipMethod", selectedShipMethod);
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
                                if (dataObj.transaction.order.totalItems) {

                                    $("#cart_item_" + dataObj.removedItem.id).remove();

                                    $("#cart_info_total_amount_value").html(numberFormat(dataObj
                                        .transaction.totalAmount, 0, ",", ".") + " VNĐ");
                                    $("#cart_info_total_amount_value").attr('data_total_amount', dataObj
                                        .transaction.totalAmount);
                                    $("input[name='ship_method']").each(function() {
                                        $(this).attr('data_fee', dataObj.shipFees[$(this).attr(
                                            'value')]);
                                    });
                                    $("#cart_info_total_discountCmt_value").html(numberFormat(dataObj
                                        .orderDiscountCmt, 0, ",", ".") + " VNĐ");
                                    $("#cart_info_total_discountCmt_value").attr("data_discount_amount",
                                        dataObj.orderDiscountCmt);
                                    $("#cart_info_ship_cost").html(numberFormat(dataObj.selectedShipCost, 0,
                                        ",", ".") + " VNĐ");
                                    $("#cart_info_orderdiscount_value").html(numberFormat(dataObj
                                        .orderDiscount, 0, ",", ".") + " VNĐ");
                                    $("#cart_info_total_discountGroup_value").html(numberFormat(dataObj
                                        .groupDiscount, 0, ",", ".") + " VNĐ");
                                    $("#cart_info_total_order_value").html(numberFormat(dataObj.transaction
                                        .totalAmount - dataObj.orderDiscountCmt - dataObj
                                        .groupDiscount, 0, ",", ".") + " VNĐ");
                                    $("#cart_info_total_bill").html(numberFormat((dataObj.transaction
                                        .totalAmount - dataObj.orderDiscountCmt - dataObj
                                        .groupDiscount - dataObj.orderDiscount + dataObj
                                        .selectedShipCost), 0, ",", ".") + " VNĐ");
                                    $("#cart_info_total_amount_subtract_discount_value").html(numberFormat((
                                            (dataObj.transaction
                                                .totalAmount - dataObj.orderDiscountCmt - dataObj
                                                .groupDiscount) - dataObj.orderDiscount), 0,
                                        ",", ".") + " VNĐ");
                                    $("#cart_info_total_discount_value").html(numberFormat(dataObj
                                        .transaction.order_discount, 0,
                                        ",", ".") + " VNĐ");
                                    $("#cart_info_total_discount_value").attr('data_discount_amount',
                                        dataObj.transaction.order_discount);

                                    $('#cart_total_items').html(dataObj.transaction.order.totalItems);
                                    $('#cart_total_products').html(dataObj.transaction.order.totalProducts);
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
                            closePreventEventLayer();

                        }
                    });
                }
            });
        </script>
    @endif

    <section class="prevent_transparent_layer prevent_transparent_layer_hidden" id="payment_alert_board">
        <div class="announce_board announce">
            <div class="announce_header">
            </div>
            <div class="announce_message" id="payment_alert_message">
            </div>
            <div class="announce_command">
                <a class="announce" href="{{ route('admin.transaction.index') }}">Danh sách đơn hàng</a>
            </div>
        </div>
    </section>
    <script>
        $("#transaction_cancel").on('click', function() {
            preventEventLayer();
            let transactionId = "{{ $transaction->id }}";
            let _token = "{{ csrf_token() }}";
            let gate = "{{ route('admin.transaction.cancel') }}";
            formData = new FormData();
            formData.append("_token", _token);
            formData.append("transactionId", transactionId);

            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data: formData,
                processData: false,
                contentType: false,
                success: function(data) {
                    var dataObj = JSON.parse(data);
                    if (dataObj.errors) {
                        failedChange("Có lỗi sảy ra, vui lòng xem lại!");

                    } else {
                        successedChange("Đã hủy thành công!");
                        $("#payment_alert_message").html("<p>Đã hủy đơn hàng thành công!</p>");
                        $("#payment_alert_board").show();

                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    }
                    closePreventEventLayer();

                }
            });

        });
    </script>
@endif

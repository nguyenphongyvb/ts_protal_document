<div class="rating_comments_box">
    <div class="rating_comments_box_header">
        <div class="rating_comments_box_commands" id="rating_comments_box_commands">
            @if (Auth::check() && isset($product))
                @if (!$product->info->doneRating)
                @else
                    <button class="button_link" title = "{{ $product->info->title }}" id="rating_comments_done"
                        data_type="product" data_item_id="{{ $product->info->id }}",
                        data_item_title="{{ $product->info->title }}"
                        data_point="{{ $product->doneRating->info->point }}"
                        data_message="{{ $product->doneRating->info->message }}"
                        data_targetPrice="{{ $product->info->targetedPrice }}"> R </button>
                @endif
            @else
                @if(isset($product))
                    <button class="button_link" title = "{{ $product->info->title }}" data-bs-toggle="modal"
                        data_targetPrice="{{ $product->info->targetedPrice }}" data-bs-target="#loginFormPopup">R</a>
                @endif
            @endif
        </div>
    </div>

</div>
@if (Auth::check())
    <script>
        let rating_product_id = null;
        document.addEventListener('DOMContentLoaded', function() {
            $(".order_comment").on("click", function(event) {
                preventEventLayer();
                rating_product_id = $(this).attr("product_id_data");
                let ratingData = {
                    type: rating_product_id,
                    item_id: rating_product_id,
                    item_title: rating_product_id,
                }     
                gotoRating(ratingData);
                closePreventEventLayer();
            });
        });

        function gotoRating(ratingData) {
            let htmlRatingCommentDom =
                `<div id="rating_` + ratingData.item_id + `" class ="rating_model_container close_rating_comments">
                <div class="rating_modal_box">
                    <div class="rating_modal_body">
                        <div class="rating_results not_rating" id="rating_results_` + ratingData.item_id + `">
                            <span class="rating_star_item" data_point="1"></span>
                            <span class="rating_star_item" data_point="2"></span>
                            <span class="rating_star_item" data_point="3"></span>
                            <span class="rating_star_item" data_point="4"></span>
                            <span class="rating_star_item" data_point="5"></span>
                        </div>`;
            if (ratingData.point) {
                htmlRatingCommentDom += `
                <div class="rating_modal_greeting" id="rating_modal_greeting_` + ratingData.item_id + `">
                    Cám ơn đánh giá của quý khách.
                </div>`;
            } else {
                htmlRatingCommentDom += `
                <div class="rating_modal_greeting" id="rating_modal_greeting_` + ratingData.item_id + `">
                    Vui lòng đánh giá sản phẩm.
                </div>`;
            }
            htmlRatingCommentDom += `
                        <form class="rating_comment" id="rating_comment_` + ratingData.item_id + `">
                            <input name="item_id" type="hidden" value="` + ratingData.item_id + `" />
                            <input name="type" type="hidden" value="` + ratingData.type + `" />
                            <input name="point" type="hidden" value="` + ratingData.point + `" />
                            <textarea
                                name="message"
                                rows="4"
                                placeholder="chân thành lắng nghe mọi ý kiến đóng góp..."></textarea>
                        </form>
                    </div>
                    <div class="rating_modal_footer">
                        <button class="submit_rating_comments" data_targetedPrice="` + ratingData.item_product_targetPrice + `">Gửi</button>
                        <button class="close_rating_comments">Đóng</button>
                    </div>
                </div>
            </div>`;
            $("body").append(htmlRatingCommentDom);

            let starResults = $("#rating_results_" + ratingData.item_id).children("span.rating_star_item");
            for (let index = 0; index < ratingData.point; index++) {
                if (!starResults.eq(index).hasClass("full_point")) {
                    starResults.eq(index).addClass("full_point");
                }
            }

            $("#rating_results_" + ratingData.item_id).on("click", ".rating_star_item", function(event) {
                let originDom = $(event.delegateTarget);
                let currentDom = $(event.currentTarget);
                ratingData.point = currentDom.attr("data_point");
                starResults.removeClass("full_point");
                for (let index = 0; index < ratingData.point; index++) {
                    if (!starResults.eq(index).hasClass("full_point")) {
                        starResults.eq(index).addClass("full_point");
                    }
                }
                if ($("#rating_modal_greeting_" + ratingData.item_id).hasClass("alert_no_point")) {
                    $("#rating_modal_greeting_" + ratingData.item_id).html("Cám ơn đánh giá của quý khách.")
                    $("#rating_modal_greeting_" + ratingData.item_id).removeClass("alert_no_point")
                }
            });
            $(".rating_model_container").on("click", function(event) {
                if ($(event.target).hasClass("close_rating_comments")) {
                    $("#rating_" + ratingData.item_id).remove();
                }
            }).on("click", ".submit_rating_comments", function() {
                preventEventLayer();
                $("#RateButton_" + rating_product_id).after("<div>Rated</div>");;
                $("#RateButton_" + rating_product_id).remove();
                if (!ratingData.point) {
                    $("#rating_modal_greeting_" + ratingData.item_id).html("Vui lòng đánh giá sản phẩm.")
                    if (!$("#rating_modal_greeting_" + ratingData.item_id).hasClass("alert_no_point")) {
                        $("#rating_modal_greeting_" + ratingData.item_id).addClass("alert_no_point")
                    }
                    closePreventEventLayer();
                    return;
                }
                let _token = "{{ csrf_token() }}";
                let targetedPrice = $(this).attr("data_targetedPrice");
                let totalDiscountComment = parseInt($('#cart_info_total_discount_value').attr("data_totaldiscountcomment"));
                let gate = "{{ route('front.ratingcart.submit') }}";


                var formData = new FormData($("#rating_comment_" + ratingData.item_id)[0]);
                formData.append("_token", _token);

                
                for (const [key, value] of Object.entries(ratingData)) {
                    formData.append(key, value);
                }
                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(data) {
                        var dataObj = JSON.parse(data);
                        console.log(dataObj);
                        if (dataObj.error) {
                            closePreventEventLayer();
                            return;
                        }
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


                        if(dataObj.starItemList){
                            for (starType of dataObj.starItemList) {
                            switch (starType) {
                                case 'full':
                                    $("#product_rating_stars").append(
                                        '<span class="rating_star full_point"></span>');
                                    break;
                                case 'half':
                                    $("#product_rating_stars").append(
                                        '<span class="rating_star half_point"></span>');
                                    break;
                                case 'empty':
                                    $("#product_rating_stars").append(
                                        '<span class="rating_star none_point"></span>');
                                    break;
                            }
                        }
                        }
                        $("#rating_" + ratingData.item_id).remove();
                        closePreventEventLayer();
                    }
                });
            });
        }
    </script>
@endif

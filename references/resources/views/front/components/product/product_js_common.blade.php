<script>
    document.addEventListener( 'DOMContentLoaded', function() {
        $(".order_minus_qty").on('click', function(e){
            e.stopPropagation();
            let qtyNode = $(this).parent().children('.order_qty').eq(0);
            let qty = qtyNode.val();
            if(qty > 1){
                qty--;
            }

            qtyNode.val(qty);

        });
        $(".order_plus_qty").on('click', function(e){
            e.stopPropagation();
            let qtyNode = $(this).parent().children('.order_qty').eq(0);
            let qty = qtyNode.val();

            qty++;

            qtyNode.val(qty);

        });

        $(".order_submit").on("click", function(e){
            e.stopPropagation();
            preventEventLayer();

            let idProduct = $(this).attr("data_id");

            let idQtyInput = $(this).parent().parent().find('.order_qty').eq(0);
            let qty = idQtyInput.val();

            let _token = "{{csrf_token()}}";
            let gate = "{{route('front.order.additem')}}";

            let formData = new FormData();
            formData.append("_token", _token);
            formData.append("id", idProduct);
            formData.append("qty", qty);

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
                        $("#cart_number_items").html(dataObj.totalItems);
                        $("#cart_announce_board").show();
                        $("#favorite_announce_board").hide();
                        setTimeout( () => {
                            $("#cart_announce_board").hide();
                        },
                        3000);
                        closePreventEventLayer();
                    }
                }
            });
        });

        $(".favorite_submit").on("click", function(e){
            e.stopPropagation();
            preventEventLayer();

            let idProduct = $(this).attr("data_id");

            let _token = "{{csrf_token()}}";
            let gate = "{{route('front.favorite.toggleitem')}}";

            let formData = new FormData();
            formData.append("_token", _token);
            formData.append("id", idProduct);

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
                        if(dataObj.status){
                            if($("#favorite_announce_board").hasClass('alert'))
                                $("#favorite_announce_board").removeClass('alert');
                            $("#favorite_announce_message").text("Đã thêm sản phẩm yêu thích.");
                            $(".favorite_"+dataObj.addItem.info.id).each(function(){
                                if(!$(this).hasClass('favored')){
                                    !$(this).addClass('favored');
                                }
                            });
                        }else{
                            if(!$("#favorite_announce_board").hasClass('alert'))
                                $("#favorite_announce_board").addClass('alert');
                            $("#favorite_announce_message").text("Đã bỏ sản phẩm yêu thích.");
                            $(".favorite_"+dataObj.addItem.info.id).each(function(){
                                if($(this).hasClass('favored')){
                                    $(this).removeClass('favored');
                                }
                            });
                        }
                        $("#cart_announce_board").hide();
                        $("#favorite_announce_board").show();

                    }
                    else{
                        if(!$("#favorite_announce_board").hasClass('alert'))
                                $("#favorite_announce_board").addClass('alert');
                            $("#favorite_announce_message").text("Có lỗi sảy ra, vui lòng thử lại");
                            $(".favorite_"+dataObj.addItem.info.id).each(function(){
                                if($(this).hasClass('favored')){
                                    $(this).removeClass('favored');
                                }
                            });
                        $("#cart_announce_board").hide();
                        $("#favorite_announce_board").show();
                    }
                    setTimeout( () => {
                            $("#favorite_announce_board").hide();
                        },
                        3000
                    );
                    closePreventEventLayer();
                }
            });
        });
    });
</script>

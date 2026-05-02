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


                        closePreventEventLayer();

                    }
                    console.log(dataObj);
                }
            });
        });
    });
</script>

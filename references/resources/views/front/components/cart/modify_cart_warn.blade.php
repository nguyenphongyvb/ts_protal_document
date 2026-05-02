<div class="cart_announce_board" id="cart_announce_board">
    <div class="cart_announce_header">
        <span class="cart_announce_close"></span>
    </div>
    <div class="cart_announce_message" id="cart_announce_message">
        - Đã thêm vào giỏ thành công.
    </div>
    <div class="cart_announce_command">
        <a href="{{route('front.order.index')}}">Xem giỏ hàng</a>
    </div>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        $(".cart_announce_close").on('click',function(e){
            e.stopPropagation();
            $("#cart_announce_board").hide();

        });
    });
</script>

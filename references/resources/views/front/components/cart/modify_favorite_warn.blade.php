<div class="favorite_announce_board" id="favorite_announce_board">
    <div class="favorite_announce_header">
        <span class="favorite_announce_close"></span>
    </div>
    <div class="favorite_announce_message" id="favorite_announce_message">
        - Đã thêm vào sản phẩm yêu thích.
    </div>
    <div class="favorite_announce_command">
        @if(auth()->check())
        <a href="{{route('front.user.favorites',['email'=>auth()->user()->email])}}"
            title="xem danh sách các sản phẩm yêu thích"
            ref="nofollow">Xem danh sách yêu thích</a>
        @endif
    </div>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        $(".favorite_announce_close").on('click',function(e){
            e.stopPropagation();
            $("#favorite_announce_board").hide();

        });
    });
</script>

<div class="profile_list_content">
    <div class="profile_list_content_header">
        <h2 class="profile_list_content_header_title actived">
            Thông tin cá nhân
        </h2>
    </div>

    <div class="profile_list_content_body" id="profile_list_content_body">
        <div class="profile_list_items">
            @foreach($favoriteItems as $product)
                @include('front.components.product.product_item')
            @endforeach
        </div>
    </div>
</div>

<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        $(".favorite_submit").each(function(){
            $(this).on('click',function(){
                let id = $(this).attr("data_id");
                $("#product_item_" +id).remove();
            });
        });
    });
</script>

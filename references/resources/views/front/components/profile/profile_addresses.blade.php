<div class="profile_list_content">
    <div class="profile_list_content_header">
        <h2 class="profile_list_content_header_title actived">
            Sổ địa chỉ nhận hàng
        </h2>
    </div>

    <div class="profile_list_content_body" id="profile_list_content_body">
        @include('front.components.profile.address')
    </div>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        $("#payment_order").remove();
    });
</script>

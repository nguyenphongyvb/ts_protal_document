<section class="menu">
    <div class="menu_header">
        Menu
    </div>
    <div class="menu_box">
        <div class="menu_label initial_show">
            Điều Hướng
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list">
            <li class="menu_item">
                <a href="{{ route('front.home') }}" target="_blank">Website</a>
            </li>
            <li class="menu_item">
                <a href="{{ route('admin.deskboard') }}">Trang Admin</a>
            </li>
            <li class="menu_item">
                <a href="">Trang Testing</a>
            </li>
            <li class="menu_item">
                <a href="{{ route('auth.logout') }}">Thoát</a>
            </li>

        </ul>
    </div>

    <div class="menu_box">
        <div class="menu_label">
            Quản lý đơn hàng
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="transactions">
            <li class="menu_item" data_targeted_item="transaction_list">
                <a href="{{ route('admin.transaction.index') }}">Danh sách đơn hàng</a>
            </li>
        </ul>
    </div>

    <div class="menu_box">
        <div class="menu_label">
            Cộng Đồng
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="network">
            <li class="menu_item" data_targeted_item="productrating">
                <a href="{{ route('admin.productrating.index') }}">Đánh giá sản phẩm</a>
            </li>
        </ul>
        <ul class="menu_list" data_actived="network">
            <li class="menu_item" data_targeted_item="productcomment">
                <a href="{{ route('admin.productcomment.index') }}">Bình luận sản phẩm</a>
            </li>
        </ul>
    </div>

    <div class="menu_box">
        <div class="menu_label">
            Sản Phẩm
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="product">
            <li class="menu_item" data_targeted_item="product_lv1">
                <a href="{{ route('admin.product-lv1.index') }}">Danh mục cấp 1</a>
            </li>
            <li class="menu_item" data_targeted_item="product_lv2">
                <a href="{{ route('admin.product-lv2.index') }}">Danh mục cấp 2</a>
            </li>
            <li class="menu_item" data_targeted_item="product_lv3">
                <a href="{{ route('admin.product-lv3.index') }}">Danh mục cấp 3</a>
            </li>
            <li class="menu_item" data_targeted_item="product_detail">
                <a href="{{ route('admin.product.index') }}">Sản phẩm chi tiết</a>
            </li>
            @if (Auth()->check())
                @if (Auth()->user()->unlock('999'))
                    <li class="menu_item" data_targeted_item="product_custom_price_edit">
                        <a href="{{ route('admin.producteditcustomprice.index') }}">Sửa báo giá</a>
                    </li>
                @endif
            @endif
            @if (Auth()->check())
                @if (Auth()->user()->unlock('999'))
                    <li class="menu_item" data_targeted_item="price_books">
                        <a href="{{ route('admin.pricebooks.index') }}">Chỉnh số thứ tự bảng</a>
                    </li>
                @endif
            @endif
            <li class="menu_item" data_targeted_item="product_quote">
                <a href="{{ route('admin.product.quoteDownload') }}">Tải bản báo giá</a>
            </li>
        </ul>
    </div>

    <div class="menu_box">
        <div class="menu_label">
            Bài Viết
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="post">
            <li class="menu_item" data_targeted_item="post_lv1">
                <a href="{{ route('admin.post-lv1.index') }}">Mục tin cấp 1</a>
            </li>
            <li class="menu_item" data_targeted_item="post_lv2">
                <a href="{{ route('admin.post-lv2.index') }}">Mục tin cấp 2</a>
            </li>
            <li class="menu_item" data_targeted_item="post_lv3">
                <a href="{{ route('admin.post-lv3.index') }}">Mục tin cấp 3</a>
            </li>
            <li class="menu_item" data_targeted_item="post_detail">
                <a href="{{ route('admin.post.index') }}">Bài viết chi tiết</a>
            </li>
        </ul>
    </div>

    <div class="menu_box">
        <div class="menu_label">
            Các Bài Viết Khác
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="articles">
            <li class="menu_item" data_targeted_item="introduction_detail">
                <a href="{{ route('admin.introduction.index') }}">Giới thiệu công ty</a>
            </li>
            <li class="menu_item" data_targeted_item="policy_detail">
                <a href="{{ route('admin.policy.index') }}">Chính Sách Kinh Doanh</a>
            </li>
            <li class="menu_item" data_targeted_item="support_detail">
                <a href="{{ route('admin.support.index') }}">Chính sách hỗ trợ</a>
            </li>
            <li class="menu_item" data_targeted_item="recruitment_detail">
                <a href="{{ route('admin.recruitment.index') }}">Chính sách tuyển dụng</a>
            </li>
        </ul>
    </div>
    @if (Auth()->user()->unlock('703'))
        <div class="menu_box">
            <div class="menu_label">
                Chiết khấu
                <span class="menu_label_arrow">
                    <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
                </span>
            </div>
            <ul class="menu_list" data_actived="discount">
                <li class="menu_item" data_targeted_item="discount-order">
                    <a href="{{ route('admin.discount-order.index') }}">Danh sách chiết khấu theo đơn hàng</a>
                </li>
                <li class="menu_item" data_targeted_item="discount-grouplv3">
                    <a href="{{ route('admin.discount-grouplv3.index') }}">Danh sách chiết khấu theo nhóm hàng</a>
                </li>
                <li class="menu_item" data_targeted_item="discount-comment">
                    <a href="{{ route('admin.discount-comment.index') }}">Danh sách chiết khấu theo bình luận</a>
                </li>
            </ul>
        </div>
    @endif

    <div class="menu_box">
        <div class="menu_label">
            Quảng Cáo
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="advertisements">
            <li class="menu_item" data_targeted_item="banner_detail">
                <a href="{{ route('admin.banner.index') }}">Danh sách banner</a>
            </li>
            <li class="menu_item" data_targeted_item="poster_detail">
                <a href="{{ route('admin.poster.index') }}">Danh sách poster</a>
            </li>
            <li class="menu_item" data_targeted_item="social_detail">
                <a href="{{ route('admin.social.index') }}">Danh sách mạng xã hội</a>
            </li>
        </ul>
    </div>

    <div class="menu_box">
        <div class="menu_label">
            Thông tin công ty
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="company">
            <li class="menu_item" data_targeted_item="contact_detail">
                <a href="{{ route('admin.contact.create') }}">Thông tin liên hệ</a>
            </li>
            <li class="menu_item" data_targeted_item="store_detail">
                <a href="{{ route('admin.store.index') }}">Thông tin cửa hàng</a>
            </li>
        </ul>
    </div>
    <div class="menu_box">
        <div class="menu_label">
            Đồng Bộ Sàn Thương Mại
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="product_sync">
            <li class="menu_item" data_targeted_item="product_lv3_sync_sendo">
                <a href="{{ route('admin.product-lv3-sync-sendo.index') }}">Sendo</a>
            </li>
            <li class="menu_item" data_targeted_item="product_lv3_sync_tiktokshop">
                <a href="{{ route('admin.product-lv3-sync-tiktok.index') }}">TikTok</a>
            </li>
        </ul>

    </div>
    <div class="menu_box">
        <div class="menu_label">
            SEO
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="seo">
            <li class="menu_item" data_targeted_item="meta_page_detail">
                <a href="{{ route('admin.meta_page.index') }}">Meta Page</a>
            </li>
        </ul>
    </div>

    <div class="menu_box">
        <div class="menu_label">
            Người Dùng
            <span class="menu_label_arrow">
                <img src="/assets/admin/images/svg/chevron-right-white.svg" alt="mũi tên phải">
            </span>
        </div>
        <ul class="menu_list" data_actived="user">
            <li class="menu_item" data_targeted_item="user_profile">
                <a href="{{ route('admin.user-profile.edit') }}">Thông tin cá nhân</a>
            </li>
            @if (Auth()->user()->unlock('702'))
                <li class="menu_item" data_targeted_item="user_management">
                    <a href="{{ route('admin.user.index') }}">Quản lý thành viên</a>
                </li>
            @endif
            @if (Auth()->user()->unlock('703'))
                <li class="menu_item" data_targeted_item="user_role">
                    <a href="{{ route('admin.user-role.index') }}">Vai trò tài khoản</a>
                </li>
            @endif
        </ul>
    </div>
</section>

<script>
    $(document).ready(function() {
        //show redirect link menu box
        if (window.innerWidth >= 992) {
            $(".initial_show").each(function() {
                var menuList = $(this).parent().children(".menu_list").eq(0);
                menuList.show();
                menuList.attr("data_status", "visible");
                imgIcon = $(this).find(".menu_label_arrow").eq(0).children("img").eq(0);
                imgIcon.attr("src", "/assets/admin/images/svg/chevron-down-white.svg");
                imgIcon.attr("alt", "mũi tên xuống");
            });
        }

        //display actived menu box
        $(".menu_list").each(function() {
            if ($(this).attr("data_actived") && $(this).attr("data_actived") ==
                "{{ $menu['name_lv1'] }}") {
                $(this).show();
                $(this).attr("data_status", "visible");
                var imgIcon = $(this).parent().find(".menu_label_arrow").eq(0).children("img").eq(0);
                imgIcon.attr("src", "/assets/admin/images/svg/chevron-down-white.svg");
                imgIcon.attr("alt", "mũi tên xuống");

                //actived lv2 menu item
                $(this).children(".menu_item").each(function() {
                    if ($(this).attr("data_targeted_item") && $(this).attr(
                        "data_targeted_item") == "{{ $menu['name_lv2'] }}") {
                        $(this).addClass('menu_item_actived');
                    }
                });


            } else {
                $(this).attr("data_status", "hidden")
            }
        });

        //toggle menu box
        $(".menu_label").on("click", function() {
            var menuList = $(this).parent().children(".menu_list").eq(0);
            if (menuList) {
                if (menuList.attr("data_status") && menuList.attr("data_status") == "hidden") {
                    menuList.slideDown(300);
                    menuList.attr("data_status", "visible");
                    imgIcon = $(this).find(".menu_label_arrow").eq(0).children("img").eq(0);
                    imgIcon.attr("src", "/assets/admin/images/svg/chevron-down-white.svg");
                    imgIcon.attr("alt", "mũi tên xuống");
                } else {
                    menuList.slideUp(300);
                    menuList.attr("data_status", "hidden");
                    imgIcon = $(this).find(".menu_label_arrow").eq(0).children("img").eq(0);
                    imgIcon.attr("src", "/assets/admin/images/svg/chevron-right-white.svg");
                    imgIcon.attr("alt", "mũi tên phải");
                }
            }

        });
    });
</script>

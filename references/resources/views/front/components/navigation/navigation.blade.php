<section id="navigation">
    <nav class="navigation_board">
        <span class="open_mobi_menu" id="open_mobi_menu"></span>
        <div class="product_search">
            @if (request()->session()->has('keyword'))
                <input type="text" class="search_product_input" id="search_product_input"
                    value="{{ request()->session()->get('keyword') }}" placeholder="nhập sản phẩm..." />
            @else
                <input type="text" class="search_product_input" id="search_product_input"
                    placeholder="nhập từ khóa..." />
            @endif
            <button title="tìm kiếm" class="search_product_submit" id="search_product_submit" type="button"></button>
        </div>

        <ul class ="menu" id="navigation_menu">
            <li class="close_mobi_menu" id="close_mobi_menu"></li>
            @if (auth()->check())
                <li class="menu_mobi_user">
                    <div class="menu_mobi_user_avatar">
                        <a href="{{ route('front.user.deskboard', ['email' => auth()->user()->email]) }}">
                            @if (auth()->user()->image)
                                @if (auth()->user()->source === 'website')
                                    <img class="user_avatar" src="/upload/images/user/thumb/{{ auth()->user()->image }}"
                                        alt="avatar">
                                @else
                                    <img class="user_avatar" src="{{ auth()->user()->image }}" alt="avatar">
                                @endif
                            @else
                                <img class="user_avatar" src="" alt="avatar">
                            @endif
                        </a>
                    </div>
                    <div class="menu_mobi_user_info">
                        <div class="menu_mobi_user_name">{{ auth()->user()->last_name }}
                            {{ auth()->user()->first_name }}</div>
                        <a href="javascript:void(0)" class="menu_mobi_user_logout user_logout">Thoát</a>
                    </div>
                </li>
            @endif
            <li class="menu_page home">
                <a href="{{ route('front.home') }}">Trang chủ</a>
            </li>
            <li class="menu_page menu_categories" id= "menu_categories">
                <div class="items_group">
                    <span class="toggle_items toggle_items_close toggle_items_lv1"></span>
                    <a href="{{ route('front.product.total') }}">Danh mục sản phẩm</a>
                </div>
                @include('front.components.navigation.product_menu')
            </li>
            <li class="menu_page">
                <a href="{{ route('front.recruit.total') }}">Tuyển dụng</a>
            </li>
            <li class="menu_page">
                <a href="{{ route('front.contact') }}">Liên hệ</a>
            </li>
            <li class="menu_page items_group menu_categories">
                <div class="items_group">
                    <span class="toggle_items toggle_items_close toggle_items_lv1"></span>
                    <a href="{{ route('front.article.total') }}">Tin tức</a>
                </div>
                @if (count($articleMenu) > 0)
                    <ul class="items_lv1" id="items_lv1">
                        @foreach ($articleMenu as $articleLv1)
                            <li class="menu_item item_lv1">
                                <div class="items_group">
                                    <a href="{{ route('front.article.lv1', ['slug' => $articleLv1->slug]) }}"
                                        title="{{ $articleLv1->title }}">
                                        {{ $articleLv1->title }}
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
            @if (Auth()->check())
                @if (Auth()->user()->unlock('701'))
                    <li class="menu_page">
                        <a href="{{ route('admin.deskboard') }}" target="_blank">Admin</a>
                    </li>
                @endif
            @endif
        </ul>
        <span class="cart">
            @if (auth()->check())
                <a href="{{ route('front.order.index') }}" class="cart_block">
                    @if (isset($cart->totalItems))
                        <span class="cart_number_items cart_total_items"
                            id="cart_number_items">{{ $cart->totalItems }}</span>
                    @else
                        <span class="cart_number_items cart_total_items" id="cart_number_items"></span>
                    @endif
                </a>
            @else
                <a href="{{ route('front.order.index') }}" class="cart_block" data-bs-toggle="modal"
                    data-bs-target="#loginFormPopup" title="giỏ hàng">
                    <span class="cart_number_items cart_total_items" id="cart_number_items"></span>
                </a>
            @endif

            @include('front.components.cart.modify_cart_warn')
            @include('front.components.cart.modify_favorite_warn')

        </span>
        @if (!auth()->check())
            <span class="login" data-bs-toggle="modal" id="showPopup" data-bs-target="#loginFormPopup">
            </span>
        @else
            <span class="user_profile">
                <a href="{{ route('front.user.deskboard', ['email' => auth()->user()->email]) }}">
                    @if (auth()->user()->image)
                        @if (auth()->user()->source === 'website')
                            <img class="user_avatar" src="/upload/images/user/thumb/{{ auth()->user()->image }}"
                                alt="avatar">
                        @else
                            <img class="user_avatar" src="{{ auth()->user()->image }}" alt="avatar">
                        @endif
                    @else
                        <img class="user_avatar" src="/assets/admin/images/no_photo.png" alt="avatar">
                    @endif
                </a>
                <ul class="menu_user_list">
                    <li class="menu_user_item">
                        <a href="{{ route('front.user.deskboard', ['email' => auth()->user()->email]) }}">Thông tin tài
                            khoản</a>
                    </li>
                    <li class="menu_user_item">
                        <a href="javascript:void(0)" class="user_logout" data_type="reload">Đăng xuất</a>
                    </li>
                </ul>
            </span>
        @endif
    </nav>
</section>
<div class="auth_popup" id="auth_popup">
    <span id="element_popup_login" class="auth_element index">@include('front.components.auth.login')</span>
    <span id="element_popup_register" class="auth_element">@include('front.components.auth.register')</span>
    <span id="element_popup_fogetpass" class="auth_element">@include('front.components.auth.forgetpassword')</span>
    @if(isset($user))
    <span id="element_popup_edit_password" class="auth_element">@include('front.components.auth.changepassword')</span>
    <span id="element_popup_edit_info" class="auth_element">@include('front.components.auth.changeinfo')</span>
    @endif
    <span class="close" id="close_popup">X</span>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        $("#showPopup").click(function(event) {
            event.preventDefault();
            $("#auth_popup").css("display", "block");
        });
        $("#resgister_popup").click(function(event) {
            event.preventDefault();
            $(".auth_element").removeClass("index");
            $("#element_popup_register").addClass("index");
        });
        $('.back_login').click(function() {
            event.preventDefault();
            $(".auth_element").removeClass("index");
            $("#element_popup_login").addClass("index");
        });
        
        $("#foget_pass").click(function(event) {
            event.preventDefault();
            $(".auth_element").removeClass("index");
            $("#element_popup_fogetpass").addClass("index");
        });
        $("#edit_user_password").click(function(event) {
            event.preventDefault();
            $("#auth_popup").css("display", "block");
            $(".auth_element").removeClass("index");
            $("#element_popup_edit_password").addClass("index");
        });
        $("#edit_user_info").click(function(event) {
            event.preventDefault();
            $("#auth_popup").css("display", "block");
            $(".auth_element").removeClass("index");
            $("#element_popup_edit_info").addClass("index");
        });

        $("#close_popup").click(function() {
            $("#auth_popup").css("display", "none");
            $(".auth_element").removeClass("index");
            $("#element_popup_login").addClass("index");
        });

        if (window.innerWidth < 1200) {
            $("#open_mobi_menu").on('click', function(event) {
                event.stopPropagation();
                if (!$("#navigation_menu").hasClass("navigation_menu_show"))
                    $("#navigation_menu").addClass("navigation_menu_show");
            });
            $("#close_mobi_menu").on('click', function(event) {
                event.stopPropagation();
                if ($("#navigation_menu").hasClass("navigation_menu_show"))
                    $("#navigation_menu").removeClass("navigation_menu_show");
            });
        }

        $(".user_logout").on("click", function(e) {
            e.stopPropagation();
            preventEventLayer();
            $(".form_alert").remove();

            let type = $(this).attr("data_type");
            let _token = "{{ csrf_token() }}";
            let gate = "{{ route('auth.logout.submit') }}";
            let formData = new FormData();
            formData.append("_token", _token);
            formData.append("type", type);

            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data: formData,
                processData: false,
                contentType: false,
                success: function(data) {
                    let dataObj = JSON.parse(data);
                    location.reload();
                }
            });
        });

        $("#search_product_submit").on('click', function() {
            let keyword = $("#search_product_input").val();
            let searchfield = '{{ $searchField }}';
            if (keyword) {
                window.location.href = '/tim-kiem/' + searchfield + '?keyword=' + keyword;
            }
        });

        $("#search_product_input").on('keypress', function(e) {
            if (e.which == 13) {
                $("#search_product_submit").click();
            }
        });
        // getProductMenu();
    });
    // const getProductMenu =  function(){
    //         let _token = "{{ csrf_token() }}";
    //         let gate = "{{ route('front.navigation.productmenu') }}";
    //         let formData = new FormData($("#modify_item_form")[0]);
    //         formData.append("_token",_token);

    //         $.ajax({
    //             url: gate,
    //             type: "post",
    //             dataType: "text",
    //             data:formData,
    //             processData: false,
    //             contentType: false,
    //             success: function(data){
    //                 $("#menu_categories").append(data);
    //             }
    //         });
    //     };
</script>

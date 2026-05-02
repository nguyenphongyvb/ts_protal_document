<div class="profile_list_menu_col">
    <div class="profile_list_menu_title" id="profile_list_menu_title">
        {{$menuColumn->title}}
        <img width="16px" height="16px" src="/assets/images/svg/list.svg" alt="danh sách"
        class="profile_list_menu_list_icon visible_lg" />
        <img width="16px" height="16px" src="/assets/images/svg/caret_down_fill.svg" alt="danh sách"
        class="profile_list_menu_list_icon visible_sm" />

    </div>
    <ul class="profile_list_menu_items" id="profile_list_menu_items">
        @if($menuColumn->actived_link == route('front.user.deskboard',['email'=>$user->email]))
        <li class="profile_list_menu_item actived">
        @else
        <li class="profile_list_menu_item">
        @endif
        <a href="{{route('front.user.deskboard',['email'=>$user->email])}}" title="Thông tin cá nhân">
                Thông tin cá nhân
            </a>
        </li>

        @if($menuColumn->actived_link == route('front.user.orders',['email'=>$user->email]))
        <li class="profile_list_menu_item actived">
        @else
        <li class="profile_list_menu_item">
        @endif
            <a href="{{route('front.user.orders',['email'=>$user->email])}}" title="Quản lý đơn hàng">
                Quản lý đơn hàng
            </a>
        </li>

        @if($menuColumn->actived_link == route('front.user.favorites',['email'=>$user->email]))
        <li class="profile_list_menu_item actived">
        @else
        <li class="profile_list_menu_item">
        @endif
            <a href="{{route('front.user.favorites',['email'=>$user->email])}}" title="Mặt hàng yêu thích">
                Mặt hàng yêu thích
            </a>
        </li>

        @if($menuColumn->actived_link == route('front.user.addresses',['email'=>$user->email]))
        <li class="profile_list_menu_item actived">
        @else
        <li class="profile_list_menu_item">
        @endif
            <a href="{{route('front.user.addresses',['email'=>$user->email])}}" title="Sổ địa chỉ giao hàng">
                Sổ địa chỉ
            </a>
        </li>
    </ul>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        function toggleMenu(){
            if(window.innerWidth < 992){
                $("#profile_list_menu_title").on('click',function(){
                    $("#profile_list_menu_items").slideToggle(100);
                });
            }
        }
        toggleMenu();
    });
</script>

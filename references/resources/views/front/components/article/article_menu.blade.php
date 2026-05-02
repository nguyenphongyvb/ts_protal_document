<div class="article_list_menu_col">
    <div class="article_list_menu_title" id="article_list_menu_title">
        {{$menuColumn->title}}
        <img width="25px" height="25px" src="/assets/images/svg/list.svg" alt="danh sách"
        class="article_list_menu_list_icon visible_lg" />
        <img width="16px" height="16px" src="/assets/images/svg/caret_down_fill.svg" alt="danh sách"
        class="article_list_menu_list_icon visible_sm" />
        
    </div>
    <ul class="article_list_menu_items" id="article_list_menu_items">
        @foreach($menuColumn->items as $index => $item)
        @if(isset($item->actived))
        <li class="article_list_menu_item actived">
            @else
        <li class="article_list_menu_item">
            @endif
            <a href="{{route($menuColumn->route_label,['slug'=>$item->slug])}}" title="{{$item->title}}">
                {{$item->title}}
            </a>
        </li>
        @endforeach
    </ul>
</div>
<script>
    function toggleMenu() {
        if (window.innerWidth < 992) {
            $("#article_list_menu_title").on('click', function() {
                $("#article_list_menu_items").slideToggle(100);
            });
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        toggleMenu();
    });
</script>

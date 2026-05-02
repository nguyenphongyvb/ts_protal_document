<section class="article_container">
    <div class="article_list_menu_col">
        <div class="article_list_menu_title" id="article_list_menu_title">
            {{$menuColumn->title}}
            <img width="16px" height="16px" src="/assets/images/svg/list.svg" alt="danh sách"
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
    <div class="article_detail">
        <div class="article_detail_header">
            <h1 class="article_detail_header_title actived">
                {{$article->content->title}}
            </h1>
        </div>
        <div class="article_detail_content">
            {!!$article->content->content!!}
        </div>
        <div class="article_detail_relate">
            <p class="article_detail_relate_publish">
                Đăng lúc {{date("H:i:s - \\n\gà\y d\/m\/Y",strtotime($article->content->created_at))}}
            </p>
            @if(isset($article->author))
            <p class="article_detail_relate_author">{{$article->content->author}}</p>
            @endif
        </div>
    </div>
</section>
<div class="article_related_container">
    @include('front.components.article.article_related')
</div>

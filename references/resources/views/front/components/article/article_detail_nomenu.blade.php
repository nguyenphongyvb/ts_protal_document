<section class="article_container no_menu">

    <div class="article_detail">
        <div class="article_detail_header">
            <h2 class="article_detail_header_title actived">
                {{$article->content->title}}
            </h2>
        </div>
        <div class="article_detail_content">
            {!!$article->content->content!!}
        </div>
        <div class="article_detail_relate">
            <p class="article_detail_relate_publish">
                Đăng lúc {{date("H:i:s - \\n\gà\y d\/m\/Y",strtotime($article->content->created_at))}}
            </p>
            @if(isset($article->content->author))
            <p class="article_detail_relate_author">{{$article->content->author}}</p>
            @endif
        </div>
    </div>
</section>
<div class="article_related_container">
    @include('front.components.article.article_related')
</div>

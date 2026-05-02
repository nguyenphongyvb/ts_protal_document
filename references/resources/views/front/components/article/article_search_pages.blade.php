<section class="article_container search">
<div class="article_list_content search">
    <div class="article_list_content_body" id="article_list_content_body">
        @foreach($articles->content as $articleKey => $article)
            <a href="{{route($articles->route,['slug' => $article->slug])}}" class = "article_list_content_body_item">
                <div class="article_list_content_body_item_image image_hidden_effect"
                    data_src="{{$imagesDir['post']['thumb']}}/{{$article->image}}"
                    data_alt="{{$article->title}}"
                >
                    <img width="200px" style="aspect-ratio : 1 / 1;" src="{{$imagesDir['post']['thumb']}}/{{$article->image}}" alt="{{$article->title}}">
                </div>
                <div class="article_list_content_body_item_detail">
                    <p class="article_list_content_body_item_title">
                        {{$article->title}}
                    </p>
                    <p class="article_list_content_body_item_publish_date">
                        {{date('\N\gà\y d\/m\/Y  - \lú\c H:i:s', strtotime($article->created_at))}}
                    </p>
                </div>
            </a>
        @endforeach
    </div>
    <div class="article_list_content_paging">
        @include('front.components.layout.paging')
    </div>
</div>
</section>



@if(count($relatedItems->items)>1)
    <div class="article_related splide" id="{{$relatedItems->code}}_article_related">
        <div class="article_related_header splide__arrows">
            <div class="article_related_title">
                {{$relatedItems->title}}
            </div>
            <img width="16px" height="16px" src="/assets/images/svg/arrow_left_white.svg" class=" article_related_command_left splide__arrow splide__arrow--prev"  id="web_product_attribute_left" />
            <img width="16px" height="16px" src="/assets/images/svg/arrow_right_white.svg" class="article_related_command_right splide__arrow splide__arrow--next" id="web_product_attribute_right" />
        </div>

        <div class="web_product_attribute_board splide__track">
            <div class="web_product_attribute_items splide__list">
                @foreach($relatedItems->items as $item)
                <div class="web_product_attribute_item splide__slide">
                    <a href="{{route($relatedItems->route,['slug' => $item->slug])}}">
                        <div class="article_related_item_img">
                            <img width="300px" height="300px" style="aspect-ratio : 1 / 1;" src="{{$imagesDir['post']['thumb']}}{{$item->image}}" alt="{{$item->name}}" />
                        </div>
                        <div class="article_related_item_more_info">
                            <h2 class="article_related_item_title">
                                {{$item->title}}
                            </h2>
                            <p class="article_related_item_description">
                                {{$item->description}}
                            </p>
                        </div>
                    </a>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <script>
        if(window.innerWidth <400){
            function runRelatedItems(){
                console.log("#{{$relatedItems->code}}_article_related")
                var related_items = new Splide( '#{{$relatedItems->code}}_article_related', {
                    type   : 'loop',
                    perPage: 1,
                    perMove: 1,
                    // autoplay    : true,
                    pauseOnHover: true,
                    lazyLoad: 'nearby',
                    pagination : false,
                    swipeDistanceThreshold: '2rem',
                }).mount();
            }
            runRelatedItems();
        }
        else if(window.innerWidth <768){
            function runRelatedItems(){
                console.log("#{{$relatedItems->code}}_article_related")
                var related_items = new Splide( '#{{$relatedItems->code}}_article_related', {
                    type   : 'loop',
                    perPage: 2,
                    perMove: 1,
                    // autoplay    : true,
                    pauseOnHover: true,
                    lazyLoad: 'nearby',
                    pagination : false,
                    swipeDistanceThreshold: '2rem',
                }).mount();
            }
            runRelatedItems();
        }
        else if(window.innerWidth <992){
            function runRelatedItems(){
                console.log("#{{$relatedItems->code}}_article_related")
                var related_items = new Splide( '#{{$relatedItems->code}}_article_related', {
                    type   : 'loop',
                    perPage: 3,
                    perMove: 1,
                    // autoplay    : true,
                    pauseOnHover: true,
                    lazyLoad: 'nearby',
                    pagination : false,
                    swipeDistanceThreshold: '2rem',
                    widthRatio: 0.25,
                }).mount();
            }
            runRelatedItems();
        }
        else {
            function runRelatedItems(){
                console.log("#{{$relatedItems->code}}_article_related")
                var related_items = new Splide( '#{{$relatedItems->code}}_article_related', {
                    type   : 'loop',
                    perPage: 4,
                    perMove: 1,
                    // autoplay    : true,
                    pauseOnHover: true,
                    lazyLoad: 'nearby',
                    pagination : false,
                    swipeDistanceThreshold: '2rem',
                }).mount();
            }
            runRelatedItems();
        }

    </script>
@endif

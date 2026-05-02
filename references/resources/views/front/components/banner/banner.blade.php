<section class="banners">
    <div class="banner_containner">
        <div class="banner_block splide"  id="banners">
            <div class="splide__arrows banner_commands">
                    <button class="splide__arrow splide__arrow--prev banner_left">
                    </button>
                    <button class="splide__arrow splide__arrow--next banner_right">
                    </button>
            </div>

            <div class="splide__track banners_box">
                    <ul class="splide__list banner_items">
                        @foreach($banners as $k => $banner)
                            <li class="splide__slide banner_item">
                                @if($banner->link)
                                <a href="{{$banner->link}}" title="{{$banner->description}}" ref="nofollow">
                                    @if($k == 0)
                                    <img width="1200px" style="aspect-ratio : 4 / 1;" class="banner_image" src="upload/images/banner/{{$banner->image}}" alt="{{$banner->description}}" />
                                    @else
                                    <img width="1200px" style="aspect-ratio : 4 / 1;" loading="lazy" class="banner_image" src="upload/images/banner/{{$banner->image}}" alt="{{$banner->description}}" />
                                    @endif
                                </a>
                                @else
                                <div>
                                    @if($k == 0)
                                    <img width="1200px" style="aspect-ratio : 4 / 1;" class="banner_image" src="upload/images/banner/{{$banner->image}}" alt="{{$banner->description}}" />
                                    @else
                                    <img width="1200px" style="aspect-ratio : 4 / 1;" loading="lazy" class="banner_image" src="upload/images/banner/{{$banner->image}}" alt="{{$banner->description}}" />
                                    @endif
                                </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
            </div>
        </div>
    </div>
</section>

<script>
    var new_products = new Splide( '#banners', {
        type   : 'loop',
        perPage: 1,
        perMove: 1,
        autoplay    : true,
        pauseOnHover: true,
        pagination : true,
        swipeDistanceThreshold: '2rem',
    } ).mount();
</script>

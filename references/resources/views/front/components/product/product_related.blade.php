<div class="product_detail_related_product">
    @if(count($relatedProducts)>0)
        <div class="web_product_attribute_container">
            <div class="web_product_attribute_nav">
                <ul class="web_product_attribute_tabs">
                    <li class="web_product_attribute_tab">
                        <span class="web_product_attribute_tab_button" data_id="web_product_new">Sản Phẩm Liên Quan</span>
                    </li>
                </ul>
            </div>
            <div class="web_product_attribute_mix" id="product_detail_related_products_slide">
                <div class="web_product_attribute_move splide__arrows">
                    <img
                        src="/assets/images/svg/chevron_left_white.svg"
                        class=" web_product_attribute_left splide__arrow splide__arrow--prev"
                        id="web_product_attribute_left"
                        alt="qua trái"
                        />
                    <img
                        src="/assets/images/svg/chevron_right_white.svg"
                        class="web_product_attribute_right splide__arrow splide__arrow--next"
                        id="web_product_attribute_right"
                        alt="qua phải"
                        />
                </div>
                <div class="web_product_attribute_board splide__track">
                    <div class="web_product_attribute_items splide__list">
                        @foreach($relatedProducts as $index => $product)
                            <div class="web_product_attribute_item splide__slide">
                                @include("front.components.product.product_item", ['lazyStatus' => 'lazy'])
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
<script>
    function related_products(){
        if(window.innerWidth <400){
            var new_products = new Splide( '#product_detail_related_products_slide', {
                type   : 'loop',
                perPage: 1,
                perMove: 1,
                autoplay    : true,
                pauseOnHover: true,
                lazyLoad: 'nearby',
                pagination : false,
                swipeDistanceThreshold: '2rem',
            } ).mount();
        }
        else if(window.innerWidth <768){
            var new_products = new Splide( '#product_detail_related_products_slide', {
                type   : 'loop',
                perPage: 2,
                perMove: 1,
                autoplay    : true,
                pauseOnHover: true,
                lazyLoad: 'nearby',
                pagination : false,
                swipeDistanceThreshold: '2rem',
            } ).mount();
        }
        else if(window.innerWidth <992){
            var new_products = new Splide( '#product_detail_related_products_slide', {
                type   : 'loop',
                perPage: 3,
                perMove: 3,
                autoplay    : true,
                pauseOnHover: true,
                lazyLoad: 'nearby',
                pagination : false,
                swipeDistanceThreshold: '2rem',
            } ).mount();
        }
        else{
            var new_products = new Splide( '#product_detail_related_products_slide', {
                type   : 'loop',
                perPage: 4,
                perMove: 4,
                autoplay    : true,
                pauseOnHover: true,
                lazyLoad: 'nearby',
                pagination : false,
                swipeDistanceThreshold: '2rem',

            } ).mount();
        }

    }
    related_products();
</script>


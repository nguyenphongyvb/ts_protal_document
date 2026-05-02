<section class="category_boards">
    <div class="category_boards_container">
    @foreach($productsCategories as $productsCategoryKey => $productsCategory)
        <div class="category_board_container">
            <div class="category_board_header">
                <a href="{{route('front.product.lv1',['slug' => $productsCategory->slug])}}">
                    <h3 class="category_board_title">{{$productsCategory->title}}</h3>
                </a>
            </div>
            <div class="category_board_blocks">
                <div class="category_board_category_image">
                @if($productsCategory->image)
                    <img
                        width="500px" height="400px"
                        loading="lazy"
                        src="{{$imagesProductDir['productLv1']['standard'].$productsCategory->image}}"
                        alt="{{$productsCategory->title}}" />
                @else
                    <img
                        width="500px" height="400px"
                        loading="lazy" src="/assets/admin/images/no_photo.png" alt="{{$productsCategory->title}}" />
                @endif
                </div>
                <div class="category_board_product_items">
                @foreach($productsCategory->activedMasterProducts as $product)
                    @if($productsCategoryKey === 0)
                        @include('front.components.product.product_item', ['lazyStatus' => 'eager'])
                    @else
                        @include('front.components.product.product_item', ['lazyStatus' => 'lazy'])
                    @endif
                @endforeach
                </div>
            </div>
        </div>
    @endforeach
    </div>

</section>


@if(!isset($lazyStatus))
    @php
    $lazyStatus = 'lazy';
    @endphp
@endif
<div class="product_item" id="product_item_{{$product->id}}">
    <a href="{{route('front.product.detail',['slug' => $product->slug])}}" class="product_image">
        @if($product->image_kiotviet)
        <img width="300px" height="300px" loading="{{$lazyStatus}}" src="{{$product->image_kiotviet}}" alt="{{$product->title}}">
        @else
        <img width="300px" height="300px" loading="{{$lazyStatus}}" src="/assets/admin/images/no_photo.png" alt="{{$product->title}}">
        @endif
    </a>

    <a href="{{route('front.product.detail',['slug' => $product->slug])}}" class="product_name">
        {{$product->title}}
    </a>
    @if(isset($product->total_on_hand))
        @if($product->total_on_hand == 0)
        <span>Kho: Liên Hệ</span>
        @else
        <span>Kho: {{$product->total_on_hand}} ({{$product->unit->unit}})</span>
        @endif
    @elseif(isset($product->totalProduct))
        @if($product->totalProduct == 0)
        <span>Kho: Liên Hệ</span>
        @else
        <span>Kho: {{$product->totalProduct}} ({{$product->unit->unit}})</span>
        @endif
    @endif
    <p class="product_retailer_price">
        <span class="price_title">Giá&nbsp:&nbsp</span>
        @if($product->maxPrice && $product->minPrice)
        @if($product->maxPrice == $product->minPrice)
        <span class="price_value">{{number_format($product->maxPrice,0,',','.')}}đ</span>
        @else
        <span class="price_value">
            {{number_format($product->minPrice,0,',','.')}}đ - {{number_format($product->maxPrice,0,',','.')}}đ
        </span>
        @endif
        @else
        <span class="price_value">Liên hệ</span>
        @endif
    </p>
    @if($product->starItemList)
    <div class="product_item_rating_stars done_rating">
        @foreach($product->starItemList as $starItemkey => $starItem)
        @if($starItem === "full")
        <span class="rating_star full_point" data_point="{{$starItemkey+1}}"></span>
        @elseif($starItem === "half")
        <span class="rating_star half_point" data_point="{{$starItemkey+1}}"></span>
        @else
        <span class="rating_star none_point" data_point="{{$starItemkey+1}}"></span>
        @endif
        @endforeach
    </div>
    @endif

    @if(auth()->check())
    @if(in_array($product->id, $favorites))
    <button title="favor" type="button" class="product_item_mark_button favorite_submit favorite_{{$product->id}} favored" data_id="{{$product->id}}"></button>
    @else
    <button title="favor" type="button" class="product_item_mark_button favorite_submit favorite_{{$product->id}}" data_id="{{$product->id}}"></button>
    @endif
    @else
    <button title="login" type="button" class="product_item_mark_button" data-bs-toggle="modal" data-bs-target="#loginFormPopup"></button>
    @endif

</div>

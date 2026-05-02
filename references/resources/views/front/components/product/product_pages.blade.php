<section class="product_pages">
    <div class="product_page_box">
        <h1 style="text-align: center; " class="article_list_content_header_title" >{{$title}}</h1>
        <div class="product_page_items">
        @foreach($products as $productKey => $product)
            @if($productKey < 4)
                @include('front.components.product.product_item', ['lazyStatus' => 'eager'])
            @else
                @include('front.components.product.product_item', ['lazyStatus' => 'lazy'])
            @endif
        @endforeach
        </div>
        @include('front.components.layout.paging')
    </div>
</section>

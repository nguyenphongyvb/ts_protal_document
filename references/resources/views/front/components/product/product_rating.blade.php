@if(!auth()->check())
<section id="product_rating" class="product_rating">
    <div id="product_rating_stars" class="product_rating_stars done_rating" data-bs-toggle="modal" data-bs-target="#loginFormPopup">
        @foreach($product->starItemList as $starItemkey => $starItem)
            @if($starItem === "full")
                <span class="rating_star full_point" data_point= "{{$starItemkey+1}}"></span>
            @elseif($starItem === "half")
                <span class="rating_star half_point" data_point= "{{$starItemkey+1}}"></span>
            @else
                <span class="rating_star none_point" data_point= "{{$starItemkey+1}}"></span>
            @endif
        @endforeach
    </div>
    <div id="product_rating_info" class="product_rating_info">
        ({{$product->totalRating}} Đánh giá)
    </div>
</section>
@elseif($product->doneRating)
<section id="product_rating" class="product_rating">
    <div id="product_rating_stars" class="product_rating_stars done_rating">
        @foreach($product->starItemList as $starItemkey => $starItem)
            @if($starItem === "full")
                <span class="rating_star full_point" data_point= "{{$starItemkey+1}}"></span>
            @elseif($starItem === "half")
                <span class="rating_star half_point" data_point= "{{$starItemkey+1}}"></span>
            @else
                <span class="rating_star none_point" data_point= "{{$starItemkey+1}}"></span>
            @endif
        @endforeach
    </div>
    <div id="product_rating_info" class="product_rating_info">
        ({{$product->totalRating}} Đánh giá)
    </div>
</section>
@elseif($product->ratings)
<section id="product_rating" class="product_rating">
    <div
        id="product_rating_stars"
        class="product_rating_stars not_rating"
        data_item_id="{{$product->id}}"
        data_item_title="{{$product->title}}"
        data_type="product">
        @foreach($product->starItemList as $starItemkey => $starItem)
            @if($starItem === "full")
                <span class="rating_star full_point" data_point= "{{$starItemkey+1}}"></span>
            @elseif($starItem === "half")
                <span class="rating_star half_point" data_point= "{{$starItemkey+1}}"></span>
            @else
                <span class="rating_star none_point" data_point= "{{$starItemkey+1}}"></span>
            @endif
        @endforeach
    </div>
    <div id="product_rating_info" class="product_rating_info">
        ({{$product->totalRating}} Đánh giá)
    </div>
</section>

<script>
    document.addEventListener( 'DOMContentLoaded', function() { 
        $(".product_rating_stars").on("click", ".rating_star" ,function(event){
            preventEventLayer();
            let ratingData = {
                type: $(event.delegateTarget).attr("data_type"),
                item_id: $(event.delegateTarget).attr("data_item_id"),
                item_title: $(event.delegateTarget).attr("data_item_title"),
                point: $(event.currentTarget).attr('data_point'),
            }
            gotoRating(ratingData);
            closePreventEventLayer();
        });
    });
</script>
@endif


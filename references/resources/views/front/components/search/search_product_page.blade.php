
<div class="web_search_product_list">
    @if(isset($responseData->header->poster))
        <div class="web_search_product_list_poster">
            <img src="{{$responseData->header->poster}}" alt="{{$responseData->header->title}}"/>
        </div>
    @endif
    <div class="web_search_product_list_header">
        @if(isset($responseData->header->title))
            {{$responseData->header->title}}
        @else
            Sản Phẩm
        @endif
    </div>

    @if(count($responseData->products)>0)
        <div class="web_search_product_list_items" id="web_search_product_list_items">
            @foreach($responseData->products as $itemIndex => $product)
                <div class="web_product_item">
                    <div class="web_product_item_box" >
                        <a href="{{$product->link}}">
                            <div class="web_product_item_img image_hidden_effect"
                                data_src="{{$product->image}}"
                                data_alt="{{$product->name}}"
                                >
                                @if($itemIndex < 6)
                                    <img src="{{$product->image}}" alt="{{$product->name}}"/>
                                @endif
                            </div>
                        </a>
                        <h4 class="web_product_item_title">
                            <a href="{{$product->link}}">
                                {{$product->name}}
                            </a>
                        </h4>
                            <div class="web_product_item_price">
                                @if($product->promote ==1)
                                    <div class="web_product_item_price_through">
                                        {{number_format($product->promote_price,0,",",".")."VNĐ"}}
                                    </div>
                                    <div class="web_product_item_price_real">
                                        {{number_format($product->price,0,",",".")."VNĐ"}}
                                    </div>

                                @else
                                    <div class="web_product_item_price_real">
                                        {{number_format($product->price,0,",",".")."VNĐ"}}
                                    </div>
                                @endif
                                <a href="tel:{{$responseData->orginformations->phone}}"  class="web_product_attribute_item_call">
                                    Gọi
                                </a>
                            </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="web_search_product_list_no_item"> - Không có kết quả nào phù hợp.</p>
    @endif

</div>

<script>
    function pagingcollections(){
        var object;
        if(window.innerWidth <768 ){
            object = new ReadMore("web_search_product_list_items","web_product_item",1, 3);
            object.enableAsynImages('image_hidden_effect','data_src','data_alt');
            object.processPaging();
            object.addReadMoreButton(2);
        }
        else if(window.innerWidth <1200 ){
            object = new PageBreak("web_search_product_list_items","web_product_item",3, 3);
            object.enableAsynImages('image_hidden_effect','data_src','data_alt');
            object.processPaging();
            object.addPageButton(5);
        }
        else{
            object = new PageBreak("web_search_product_list_items","web_product_item",3, 4);
            object.enableAsynImages('image_hidden_effect','data_src','data_alt');
            object.processPaging();
            object.addPageButton(5);
        }
    }

    pagingcollections();
</script>


@if(count($productsMenu)>0)
<ul class="items_lv1" id="items_lv1">
@foreach($productsMenu as $productLv1)
    <li class="menu_item item_lv1">
        <div class="items_group">
            @if(count($productLv1->childrenHierarchyItems)>0)
            <span class="toggle_items toggle_items_close toggle_items_lv2"></span>
            @endif
            <a href="{{route('front.product.lv1',['slug'=>$productLv1->slug])}}" title="{{$productLv1->title}}">
                {{$productLv1->title}}
            </a>
        </div>
        @if(count($productLv1->childrenHierarchyItems)>0)
        <ul class="items_lv2">
        @foreach($productLv1->childrenHierarchyItems as $productLv2)
            <li class="menu_item item_lv2">
                <div class="items_group">
                    @if(count($productLv2->childrenHierarchyItems)>0)
                    <span class="toggle_items toggle_items_close toggle_items_lv3"></span>
                    @endif
                    <a href="{{route('front.product.lv2',['slug'=>$productLv2->slug])}}" title="{{$productLv2->title}}">
                        {{$productLv2->title}}
                    </a>
                </div>
                @if(count($productLv2->childrenHierarchyItems)>0)
                <ul class="items_lv3">
                @foreach($productLv2->childrenHierarchyItems as $productLv3)
                    <li class="menu_item item_lv3">
                        <div class="items_group">
                            <a href="{{route('front.product.lv3',['slug'=>$productLv3->slug])}}" title="{{$productLv2->title}}">
                                {{$productLv3->title}}
                            </a>
                        </div>
                    </li>
                @endforeach
                </ul>
                @endif
            </li>
        @endforeach
        </ul>
        @endif
    </li>
@endforeach
</ul>
@endif
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        if(window.innerWidth < 1200){
            $(".toggle_items_lv1").on("click",function(event){
                event.stopPropagation();
                if($(this).hasClass("toggle_items_close")){

                    $(this).removeClass("toggle_items_close");
                    $(this).addClass("toggle_items_open");

                    let ulList = $(this).parent().parent().children(".items_lv1");
                    ulList.each(function(event){
                        if(!$(this).hasClass("items_lv1_visible"))
                        $(this).addClass("items_lv1_visible");
                    });

                }else{

                    $(this).removeClass("toggle_items_open");
                    $(this).addClass("toggle_items_close");

                    let ulList = $(this).parent().parent().children(".items_lv1");
                    ulList.each(function(event){
                        if($(this).hasClass("items_lv1_visible"))
                        $(this).removeClass("items_lv1_visible");
                    });

                }
            });
            $(".toggle_items_lv2").on("click",function(event){
                event.stopPropagation();

                if($(this).hasClass("toggle_items_close")){

                    $(this).removeClass("toggle_items_close");
                    $(this).addClass("toggle_items_open");

                    let ulList = $(this).parent().parent().children(".items_lv2");
                    ulList.each(function(event){
                        if(!$(this).hasClass("items_lv2_visible"))
                        $(this).addClass("items_lv2_visible");
                    });

                }else{

                    $(this).removeClass("toggle_items_open");
                    $(this).addClass("toggle_items_close");

                    let ulList = $(this).parent().parent().children(".items_lv2");
                    ulList.each(function(event){
                        if($(this).hasClass("items_lv2_visible"))
                        $(this).removeClass("items_lv2_visible");
                    });

                }
            });
            $(".toggle_items_lv3").on("click",function(event){
                event.stopPropagation();
                if($(this).hasClass("toggle_items_close")){

                    $(this).removeClass("toggle_items_close");
                    $(this).addClass("toggle_items_open");

                    let ulList = $(this).parent().parent().children(".items_lv3");
                    ulList.each(function(event){
                        if(!$(this).hasClass("items_lv3_visible"))
                        $(this).addClass("items_lv3_visible");
                    });

                }else{

                    $(this).removeClass("toggle_items_open");
                    $(this).addClass("toggle_items_close");

                    let ulList = $(this).parent().parent().children(".items_lv3");
                    ulList.each(function(event){
                        if($(this).hasClass("items_lv3_visible"))
                        $(this).removeClass("items_lv3_visible");
                    });

                }
            });
        }
    });
</script>
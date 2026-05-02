<div class="footer_menu">
    <div class="footer_menu_block footer_menu_introduction">
        <h4 class="footer_menu_block_tilte">
            Thông tin công ty
        </h4>
        <ul class="footer_menu_block_list">
            @foreach($introductions as $introduction)
            <li class="footer_menu_block_item">
                <a href="{{route('front.introduction.detail',['slug' => $introduction->slug])}}"
                    title="{{$introduction->title}}">{{$introduction->title}}
                </a>
            </li>
            @endforeach
        </ul>
    </div>
    <div class="footer_menu_block footer_menu_policy">
        <h4 class="footer_menu_block_tilte">
            Chính sách mua hàng
        </h4>
        <ul class="footer_menu_block_list">
            @foreach($policies as $policy)
            <li class="footer_menu_block_item">
                <a href="{{route('front.policy.detail',['slug' => $policy->slug])}}" title="{{$policy->title}}">
                    {{$policy->title}}
                </a>
            </li>
            @endforeach
        </ul>
    </div>
    <div class="footer_menu_block footer_menu_support">
        <h4 class="footer_menu_block_tilte">
            Hỗ trợ khách hàng
        </h4>
        <ul class="footer_menu_block_list">
            @foreach($supports as $support)
            <li class="footer_menu_block_item">
                <a href="{{route('front.support.detail',['slug' => $support->slug])}}" title="{{$support->title}}">
                    {{$support->title}}
                </a>
            </li>
            @endforeach
        </ul>
    </div>
    <div class="footer_menu_block footer_menu_quote">
        <h4 class="footer_menu_block_tilte">
            Tải bảng báo giá
        </h4>
        <ul class="footer_menu_block_list">
            @if(auth()->user())
                @if(auth()->user()->unlock('103'))
                    <li class="footer_menu_block_item">
                        <a href="{{route('front.quote.total',['type' => 'wholesaler'])}}"
                            title="bảng giá tất cả sản phẩm"
                            ref="nofollow">Tất Cả Sản Phẩm</a>
                    </li>
                    @foreach($productsMenu as $productLv1)
                    <li class="footer_menu_block_item">
                        <a href="{{route('front.quote.category',['type' => 'wholesaler', 'categoryId' => $productLv1->id])}}"
                            title="bảng giá {{$productLv1->title}}"
                            ref="nofollow">{{$productLv1->title}}</a>
                    </li>
                    @endforeach
                @else
                    <li class="footer_menu_block_item">
                        <a href="{{route('front.quote.total',['type' => 'retailer'])}}"
                            title="bảng giá tất cả sản phẩm"
                            ref="nofollow">Tất Cả Sản Phẩm</a>
                    </li>
                    @foreach($productsMenu as $productLv1)
                    <li class="footer_menu_block_item">
                        <a href="{{route('front.quote.category',['type' => 'retailer', 'categoryId' => $productLv1->id])}}"
                            title="bảng giá {{$productLv1->title}}"
                            ref="nofollow">
                            {{$productLv1->title}}
                        </a>
                    </li>
                    @endforeach
                @endif
            @else
                <li class="footer_menu_block_item">
                    <a href="{{route('front.quote.total',['type' => 'retailer'])}}"
                        title="bảng giá tất cả sản phẩm"
                        ref="nofollow">Tất Cả Sản Phẩm</a>
                </li>
                @foreach($productsMenu as $productLv1)
                <li class="footer_menu_block_item">
                    <a href="{{route('front.quote.category',['type' => 'retailer', 'categoryId' => $productLv1->id])}}"
                        title="bảng giá {{$productLv1->title}}"
                        ref="nofollow">{{$productLv1->title}}</a>
                </li>
                @endforeach

            @endif
        </ul>
    </div>
    <div class="footer_menu_block footer_menu_productcategory">
        <h4 class="footer_menu_block_tilte">
            Danh Mục Sản Phẩm
        </h4>
        <ul class="footer_menu_block_list">
            @foreach($productsMenu as $productLv1)
            <li class="footer_menu_block_item">
                <a href="{{route('front.product.lv1',['slug' => $productLv1->slug])}}" title="{{$productLv1->title}}">
                    {{$productLv1->title}}
                </a>
            </li>
            @endforeach
        </ul>
    </div>
    <div class="footer_menu_block footer_menu_call_center">
        <h4 class="footer_menu_block_tilte">
            Tổng đài hỗ trợ
        </h4>
        <ul class="footer_menu_block_list footer_menu_block_call_center">
            <li>
                <img
                    src="/upload/images/contact/thumb/{{$contact->sub_logo}}"
                    alt="{{$contact->name}}"
                    width="256px" style="aspect-ratio : 1 / 1;" loading="lazy"
                    >
            </li>
        </ul>
    </div>
    <div class="footer_menu_block footer_menu_fanpage">
        <h4 class="footer_menu_block_tilte">
            Mạng Xã Hội
        </h4>
        <ul class="footer_menu_block_list">
            <li>
                <iframe
                    loading="lazy" title="fanpage facebook"
                    src="https://www.facebook.com/plugins/page.php?href=https%3A%2F%2Fwww.facebook.com%2FTuyetSonComputer%2F&tabs=timeline&width=290&height=500&small_header=false&adapt_container_width=true&hide_cover=false&show_facepile=true&appId=1782342402044326" width="100%" height="500" style="border:none;overflow:hidden" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>
            </li>
        </ul>
    </div>
</div>

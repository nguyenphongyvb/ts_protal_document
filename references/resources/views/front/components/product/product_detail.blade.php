<section class="product_detail">
    <div class="product_detail_gallery_container" id="product_detail_gallery_container">
        @include('front.components.product.product_gallery')
    </div>
    <div class="product_detail_info">
        <h1 class="product_detail_title" id="product_detail_title">
            {{ $product->title }}
            @if (count($product->attributes))
            &nbsp(&nbsp{{ implode(' - ', $bunchOfProductsData['activedProduct']['attributes']) }}&nbsp)
            @endif
        </h1>
        @include('front.components.product.product_rating')
        @if ($product->brand)
        <p class="product_detail_info_attr">
            <span class="product_detail_info_attr_label">
                {{ mb_convert_case('Thương Hiệu', MB_CASE_TITLE, 'UTF-8') }}&nbsp:&nbsp
            </span>
            <span class="product_detail_info_attr_value">
                {{ $product->brand }}
            </span>
        </p>
        @endif
        @if ($bunchOfProductsData)
        @include('front.components.product.product_detail_attr_unit')
        @endif
        <p class="product_detail_info_attr" id="product_detail_info_invetory">
            @if(isset($product->activeInvetories[0]))
            @if ($product->activeInvetories)
            @foreach ($product->activeInvetories as $invetory)
            @if ($invetory->on_hand > 0)
            <span
                class="product_detail_info_attr_label">{{ mb_convert_case($invetory->branch_name, MB_CASE_TITLE) }}:</span>
            <span class="product_detail_info_attr_value">
                {{ number_format($invetory->on_hand, 0, ',', '.') }} {{ $product->unit->unit }}
            </span><br><br>
            @else
            <span
                class="product_detail_info_attr_label">{{ mb_convert_case($invetory->branch_name, MB_CASE_TITLE) }}: &nbsp&nbsp</span>
            <span class="product_detail_info_attr_value">
                Liên hệ
            </span><br><br>

            @endif
            @endforeach
            @else
        <div>
            <span class="product_detail_info_attr_value invetory_outofstock">Tồn Kho&nbsp:&nbsp</span>
            <span class="product_detail_info_attr_label">
                <!-- Kho rỗng -->
                Liên hệ
            </span><br>
        </div>
        @endif
        @else
        <span
            class="product_detail_info_attr_label">Tồn kho Hóc Môn: </span>
        <span class="product_detail_info_attr_value">
            Ngừng kinh doanh
        </span>
        @endif


        </p>
        {{-- <-- thue --> --}}
        <p class="product_detail_info_attr">
            <span
                class="product_detail_info_attr_label">Thuế GTGT: &nbsp&nbsp</span>
            @if(isset($taxProductValue->value))
            <span class="product_detail_info_attr_value">
                @if($taxProductValue->value <0)
                    {{$taxProductValue->name}}
                    @else
                    {{$taxProductValue->name}}
                    @endif
                    </span>
                    @else
                    <span class="product_detail_info_attr_value">
                        + VAT
                    </span>
                    @endif
        </p>
        {{-- thue --}}
        {{-- <-- bao hanh --> --}}
        <p class="product_detail_info_attr">
            <span
                class="product_detail_info_attr_label">Bảo Hành: &nbsp&nbsp</span>
            <span class="product_detail_info_attr_value">
                {{$warrantyValue}}
            </span>
        </p>
        {{-- bao hanh --}}
        <p class="product_detail_info_price" id="product_detail_info_price">
            @if (isset($product->prices[0]))
            <span class="product_detail_info_price_real">Giá : </span><span class="product_detail_info_price_real">{{ number_format($product->prices[0]->price, 0, ',', '.') }} VND</span>
            @else
            <span class="product_detail_info_price_real">Giá Liên Hệ</span>
            @endif
        </p>
        <div class="product_detail_order_info">
            <div class="product_detail_info_attr" id="product_detail_info_qty">
                <label class="product_detail_info_attr_label" for="product_detail_{{ $product->id }}">Số lượng
                    :</label>
                <div class="product_detail_info_attr_value order_qty_block">
                    <span class="order_minus_qty"></span>
                    <input class="order_qty" id="product_detail_{{ $product->id }}" type="text" value=1 />
                    <span class="order_plus_qty"></span>
                </div>
            </div>
            <div class="product_detail_order" id="product_detail_order_submit">
                @if($product->status)
                    @if (auth()->check())
                        <button type="button" class="product_detail_order_button order_submit"
                            data_id="{{ $product->id }}" title="đặt hàng">Đặt hàng</button>
                        @if (in_array($product->id, $favorites))
                        <button type="button"
                            class="product_detail_mark_button favorite_submit favorite_{{ $product->id }} favored"
                            data_id="{{ $product->id }}" title="yêu thích"></button>
                        @else
                        <button type="button"
                            class="product_detail_mark_button favorite_submit favorite_{{ $product->id }}"
                            data_id="{{ $product->id }}" title="yêu thích"></button>
                        @endif
                    @else
                        <button type="button" class="product_detail_order_button" data-bs-toggle="modal"
                            data-bs-target="#loginFormPopup" title="đặt hàng" id="product_order_login">Đặt hàng</button>
                        <button type="button" class="product_detail_mark_button" data-bs-toggle="modal"
                            data-bs-target="#loginFormPopup" title="yêu thích" id="favorite_modal_login"></button>
                    @endif
                @else
                    <button type="button" class="product_detail_order_button stop_sale"
                        title="đặt hàng">Ngừng Kinh Doanh</button>
                    @if (auth()->check())
                        @if (in_array($product->id, $favorites))
                        <button type="button"
                            class="product_detail_mark_button favorite_submit favorite_{{ $product->id }} favored"
                            data_id="{{ $product->id }}" title="yêu thích"></button>
                        @else
                        <button type="button"
                            class="product_detail_mark_button favorite_submit favorite_{{ $product->id }}"
                            data_id="{{ $product->id }}" title="yêu thích"></button>
                        @endif
                    @else
                        <button type="button" class="product_detail_mark_button" data-bs-toggle="modal"
                            data-bs-target="#loginFormPopup" title="yêu thích" id="favorite_modal_login"></button>
                    @endif
                @endif
            </div>
        </div>
    </div>
    <section class="product_detail_more_detail_container">
        <div class="product_detail_more_detail">
            <ul class="product_detail_more_detail_tabs" id="product_detail_more_detail_tabs">
                @if (isset($product->content))
                <li class="product_detail_more_detail_tab actived" data_id="product_detail_more_detail_detail">
                    Giới thiệu
                </li>
                @endif
                @if (isset($product->specification))
                <li class="product_detail_more_detail_tab" data_id="product_detail_more_detail_specification">
                    Thông tin
                </li>
                @endif
                @if (isset($product->productmanual))
                <li class="product_detail_more_detail_tab" data_id="product_detail_more_detail_productmanual">
                    Hướng dẫn
                </li>
                @endif
            </ul>
            <div class="product_detail_more_detail_contents" id="product_detail_more_detail_contents">
                @if (isset($product->content))
                <div class="product_detail_more_detail_content actived" id="product_detail_more_detail_detail">
                    {!! $product->content !!}
                </div>
                @endif
                @if (isset($product->specification))
                <div class="product_detail_more_detail_content" id="product_detail_more_detail_specification">
                    {{ $product->specification }}
                </div>
                @endif
                @if (isset($product->productmanual))
                <div class="product_detail_more_detail_content" id="product_detail_more_detail_productmanual">
                    {{ $product->productmanual }}
                </div>
                @endif
            </div>
            @include('front.components.contact.contact')
        </div>

        <div class="product_detail_network">
            @include('front.components.product.product_rating_results')
            @include('front.components.product.product_comments')
        </div>
        <div id="auth-info" data-authenticated="{{ auth()->check() }}"></div>
    </section>
</section>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var isAuthenticated = $("#auth-info").attr("data-authenticated");
        if (isAuthenticated != 1) {
            $('.rating_star.none_point').on('click', function(event) {
                event.preventDefault();
                $("#auth_popup").css("display", "block");
            });
        }

        $('.protected_auth').on('click', function() {
            event.preventDefault();
            $("#auth_popup").css("display", "block");
        });
        $('#product_order_login').on('click', function() {
            event.preventDefault();
            $("#auth_popup").css("display", "block");
        });
        $('#favorite_modal_login').on('click', function() {
            event.preventDefault();
            $("#auth_popup").css("display", "block");
        });
        $('#comment_modal_login').on('click', function() {
            event.preventDefault();
            $("#auth_popup").css("display", "block");
        });

        function changeTab(tabs_id, contents_id) {
            var tabs = $('#' + tabs_id).children();
            var contents = $('#' + contents_id).children();
            tabs.each(function() {
                $(this).on('click', function() {
                    var data_id = $(this).attr('data_id');
                    var contentNode = $('#' + data_id);
                    tabs.each(function() {
                        if ($(this).attr('data_id') != data_id) {
                            if ($(this).hasClass('actived'))
                                $(this).removeClass('actived');
                        } else {
                            if ($(this).hasClass('actived') == false)
                                $(this).addClass('actived');
                        }
                    });
                    contents.each(function() {
                        if ($(this).attr('id') != data_id) {
                            if ($(this).hasClass('actived'))
                                $(this).removeClass('actived');
                        } else {
                            if ($(this).hasClass('actived') == false)
                                $(this).addClass('actived');
                        }
                    });
                });
            })
        }
        changeTab('product_detail_more_detail_tabs', 'product_detail_more_detail_contents');
    });
</script>
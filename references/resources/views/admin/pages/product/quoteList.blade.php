@extends('admin.skeleton')
@section('content')
    <div class="footer_menu_block footer_menu_quote">
        <h4 class="footer_menu_block_tilte">
            Tải bảng báo giá
        </h4>
        <label>Loại bảng báo giá</label>
        <select name="quote-select" id="quote-chosse">
            @foreach ($listQuotes as $listQuote)
                <option value="{{ $listQuote->id_kiotviet_book }}">{{ $listQuote->book_description }}</option>
            @endforeach
        </select>
        <ul class="footer_menu_block_list">
            @if (auth()->user())
                @if (auth()->user()->unlock('103'))
                    @foreach ($productsMenu as $productLv1)
                        <li class="footer_menu_block_item">
                            <a href="{{ route('front.quote.category', ['type' => 'wholesaler', 'categoryId' => $productLv1->id]) }}"
                                title="bảng giá {{ $productLv1->title }}" ref="nofollow">{{ $productLv1->title }}</a>
                        </li>
                    @endforeach
                @else
                    @foreach ($productsMenu as $productLv1)
                        <li class="footer_menu_block_item">
                            <a href="{{ route('front.quote.category', ['type' => 'retailer', 'categoryId' => $productLv1->id]) }}"
                                title="bảng giá {{ $productLv1->title }}" ref="nofollow">
                                {{ $productLv1->title }}
                            </a>
                        </li>
                    @endforeach
                @endif
            @else
                @foreach ($productsMenu as $productLv1)
                    <li class="footer_menu_block_item">
                        <a href="{{ route('front.quote.category', ['type' => 'retailer', 'categoryId' => $productLv1->id]) }}"
                            title="bảng giá {{ $productLv1->title }}" ref="nofollow">{{ $productLv1->title }}</a>
                    </li>
                @endforeach
            @endif
        </ul>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selectElement = document.getElementById('quote-chosse');
            selectElement.addEventListener('change', function(event) {
                const selectedValue = parseInt(selectElement.value);
                let type;
                switch (selectedValue) {
                    case 1000000:
                        type = 'retailer';
                        break;
                    case 3002:
                        type = 'wholesaler';
                        break;
                    case 3009:
                        type = 'salervip';
                        break;
                    case 3103:
                        type = 'provideservice';
                        break;
                    case 7401:
                        type = 'ecommerce';
                        break;
                    case 8381:
                        type = 'export';
                        break;
                    default:
                        type = 'retailer';
                }
                changeType(type);
            });
        });

        function changeType(newType) {
            const links = document.querySelectorAll('.footer_menu_block_item a');
            links.forEach(link => {
                let url = new URL(link.href);
                let path = url.pathname;
                path = path.replace(/\/(retailer|wholesaler|salervip|provideservice|ecommerce|export)\//, '/' +
                    newType + '/');
                url.pathname = path;
                link.href = url.toString();
            });
        }
    </script>
@endsection
@section('script')
@endsection

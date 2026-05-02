<table class="list_table table table-bordered table-sm" id="list_table" width="100%">
    <thead>
        <tr>
            <th class="text-center">
                SKU
                <input type="checkbox" name="selectAllItem" id="selectAllItem" />
            </th>
            <th class="text-center">Tên SP</th>
            <th class="text-center">Vốn Kiot VNĐ</th>
            <th class="text-center">Vốn cập nhật VNĐ</th>
            <th class="text-center">Loại</th>
            <th class="text-center">Giá Trị</th>
            <th class="text-center">% VND</th>
            <th class="text-center">Đơn giá</th>
            <th class="text-center">Lệnh</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($listItems as $item)
        @php
        $rowspan = count($item->active_edit_custom_prices);
        @endphp
        @foreach ($item->active_edit_custom_prices as $index => $activePrice)

        <tr>
            @if ($index === 0)
            <td rowspan="{{ $rowspan }}" class="text-center">{{ $item->code_kiotviet }}
                <br>
                <input type="checkbox" id="product_checkbox_{{ $item->id_kiotviet }}" class="select-sku-checkbox" data-product-id="{{$item->id_kiotviet}}" />
            </td>
            <td rowspan="{{ $rowspan }}"><b>{{ $item->full_title }}</b></td>
            <td id="kiot_capital_price_{{ $item->id_kiotviet }}" rowspan="{{ $rowspan }}"
                data-price="{{ $item->invetories[0]->cost }}">
                {{ number_format($item->invetories[0]->cost, 0, '', '.') }}
            </td>
            <td rowspan="{{ $rowspan }}">
                <input type="text" name="kiot_update_price_{{ $item->id_kiotviet }}"
                    id="kiot_update_price_{{ $item->id_kiotviet }}"
                    class="form-control form-control-sm text-center update-on-hand"
                    value="{{ number_format($activePrice->update_price, 0, '', '.') }}"
                    data-id="{{ $item->id_kiotviet }}" style="width: 80px;" />
            </td>
            @endif

            <td>{{ $activePrice->price_book->book_description == 'default' ? 'chung' : $activePrice->price_book->book_description }}</td>
            <td>
                <input type="text" id="price_value_{{ $activePrice->id_kiotviet_book }}_{{ $item->id_kiotviet }}"
                    name="price_value_{{ $activePrice->id_kiotviet_book }}_{{ $item->id_kiotviet }}"
                    class="form-control form-control-sm text-end" style="width: 90px;"
                    value="{{ number_format($activePrice->price_value, 0, '', '.') }}" placeholder="Giá trị" />
            </td>
            <td>
                <input type="radio" price-book="{{ $activePrice->id_kiotviet_book }}"
                    class="price_type_{{ $item->id_kiotviet }}"
                    name="price_type_{{ $activePrice->id_kiotviet_book }}_{{ $item->id_kiotviet }}" value="%"
                    {{ $activePrice->price_type == 1 || ($activePrice->price_type == 1 && $activePrice->price_value == 1.0) ? 'checked' : '' }}>
                <input type="radio" price-book="{{ $activePrice->id_kiotviet_book }}"
                    class="price_type_{{ $item->id_kiotviet }}"
                    name="price_type_{{ $activePrice->id_kiotviet_book }}_{{ $item->id_kiotviet }}" value="VND"
                    {{ $activePrice->price_type == 0 && $activePrice->price_value != 1.0 ? 'checked' : '' }}>
                <div id="price_type_label_{{ $activePrice->id_kiotviet_book }}_{{ $item->id_kiotviet }}">
                    {{ $activePrice->price_type == 1 || ($activePrice->price_type == 1 && $activePrice->price_value == 1.0) ? '%' : 'vnđ' }}
                </div>
            </td>
            <td name="price_unit_{{ $activePrice->id_kiotviet_book }}_{{ $item->id_kiotviet }}">
                {{ number_format($activePrice->price_unit, 0, '', '.') }}
            </td>

            @if ($index === 0)
            <td rowspan="{{ $rowspan }}">
                <span class="sync-kiot-button" id="sync_product_price_custom_{{ $item->id_kiotviet }}">🔄</span>
            </td>
            @endif
        </tr>
        @endforeach
        @endforeach
    </tbody>
</table>
<style>
    .blinking-border {
        animation: blinkBorder 1s infinite;
    }

    @keyframes blinkBorder {
        0% {
            outline: 2px solid red;
        }

        50% {
            outline: 2px solid yellow;
        }

        100% {
            outline: 2px solid red;
        }
    }

    .list_table th,
    .list_table td {
        font-size: 13px;
        padding: 4px 6px;
    }

    @media (max-width: 768px) {

        .list_table th:nth-child(3),
        .list_table td:nth-child(3),
        .list_table th:nth-child(4),
        .list_table td:nth-child(4) {
            display: none;
        }
    }

    .sync-kiot-button {
        font-size: 20px;

    }

    .sync-kiot-button:hover {
        cursor: pointer;
    }
</style>
@include('admin.components.productseditcustomprice.price_scripts')
@include('admin.components.scripts.list_content_table')
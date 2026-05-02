<table class = "price_book_table">
    <tr class="thead">
        <th>
            Hiện
        </th>
        <th class="left-headtb">
            STT
        </th>
        <th class="right-headtb">
            Tên bảng
        </th>
    </tr>
    @foreach ($listItems as $item)
        <tr class="right_tbody">
            <td class="left_tbodytb"><input id="status_{{ $item->id_kiotviet_book }}" type="checkbox" {{ $item->status == 1 ? 'checked' : '' }}></td>
            <td class="left_tbodytb" id="number_{{ $item->id_kiotviet_book }}">
                <input key_id_book = {{$item->id_kiotviet_book}} id="input_fill_no_of_pricebook_{{$item->id_kiotviet_book}}" type='text' value={{ $item->no }} class='input_type_no'>
            </td>
            <td class="right_tbodytb">
                {{ $item->book_description }}
            </td>
        </tr>
    @endforeach
</table>
<style>
    .right_tbody {
        
    }

    .price_book_table {
        border: solid 1px black;
        text-align: center;
        width: 100%;
        
    }

    .thead {
        border: solid 1px black;

        width: 30%;
        
    }

    .left-headtb {
        border: solid 1px black;

        
    }

    .right-headtb {
        
    }

    .left_tbodytb {
        border: solid 1px black;
        width: 15%;
        
    }

    .right_tbodytb {
        border: solid 1px black;
        text-align: left;
    }

    .input_type_no {
        width: 30%;
        text-align: center;
        border: solid 0.5px black;
    }
</style>

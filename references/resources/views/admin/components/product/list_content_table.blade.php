<table class="list_table" id="list_table" width="100%">
    <tr class="list_row">
        <th class="list_th_no actived_column_sort" data_column="no" data_value="{{isset($listConfig->sorts['no'])?$listConfig->sorts['no']:null}}">
            STT
        </th>
        <th class="list_th_image">
            Hình Ảnh
        </th>
        <th class="list_th_title actived_column_sort" data_column="title" data_value="{{isset($listConfig->sorts['title'])?$listConfig->sorts['title']:null}}">
            Chủ đề
        </th>
        <th class="text-center">
            Slượng
        </th>
        <th class="text-center">
            ĐV
        </th>
        <th class="text-end">
            TLượng(g)
        </th>
        <th class="list_th_display actived_column_sort" data_column="status" data_value="{{isset($listConfig->sorts['status'])?$listConfig->sorts['status']:null}}" >
            Hiện
        </th>
        <th class="text-center">
            Thuế
        </th>
        <th class="text-center">
            Bảo Hành
        </th>
        <th class="list_th_command">
            Lệnh
        </th>
    </tr>
    @foreach($listItems as $item)
        <tr>
            <td class="list_td_no">
                {{$item->no}}
            </td>
            <td class="list_td_image">
                @if($item->image_kiotviet)
                <img src="{{$item->image_kiotviet}}" alt="{{$item->title}}">
                @elseif($item->image)
                    <img src="{{'/'.$imagesDir['thumb'].'/'.$item->image}}" alt="{{$item->title}}">
                @else
                    <img src="{{'/assets/admin/images/no_photo.png'}}" alt="{{$item->title}}">
                @endif
            </td>
            <td class="list_td_title">
                <a href="{{route('admin.'.$labelRoute.'.edit',['id'=>$item->id])}}" >
                    {{$item->title}}
                    @if($item->attribute_value)
                    ({{$item->attribute_value}})
                    @endif
                </a>
            </td>
            <td class="text-center">
                @if($item->on_hand)
                    {{number_format($item->on_hand,0,',','.')}}
                @else
                    -
                @endif
            </td>
            <td class="text-center">
                {{$item->unit}}
            </td>
            <td class="text-end">
                {{number_format($item->weight,0,',','.')}}
            </td>
            <td class="list_td_display">
                @if($item->status == 1)
                    <input type="checkbox" class="change_status_items" data_id="{{$item->id}}" name="display_item_{{$item->id}}" checked="checked">
                @else
                    <input type="checkbox" class="change_status_items" data_id="{{$item->id}}" name="display_item_{{$item->id}}">
                @endif
            </td>
            <td class="text-center">
                <select name="product-tax" data_id="{{$item->id}}" class="choose-product-tax">
                    @if($item->tax_product_code == null)
                        <option value="Null" selected>+ VAT</option>
                    @endif
                    @foreach($taxInfomations as $taxInfomation)
                        @if($taxInfomation->tax_code == $item->tax_product_code)
                        <option value="{{$taxInfomation->tax_code}}" selected>{{$taxInfomation->name}}</option>
                        @else
                        <option value="{{$taxInfomation->tax_code}}">{{$taxInfomation->name}}</option>
                        @endif
                    @endforeach
                </select>
            </td>
            <td class="text-center">
                @if(isset($item->warranty) && $item->warranty!= "null")
                    <label id="warranty_show_value_{{$item->id}}">{{$item->textLabelwarranty}}</label>
                @else
                <label id="warranty_show_value_{{$item->id}}">{{$item->textLabelwarranty}}</label>
                @endif

                <select name="warranty" class="choose-warranty" data_id="{{$item->id}}">
                    <option value="null" changeDay="no" @if($item->warranty == null || $item->warranty == "null") selected @endif>Liên hệ</option>

                    <option value="NOWA" changeDay="no" @if($item->warranty == "NOWA") selected @endif>K0 BH</option>

                    @if(isset($item->warranty) && $item->warranty!= "null")
                        <option  changeDay="yes" value="{{$item->warranty}}" >Đổi</option>
                        <option  changeDay="G"  value="{{$item->warranty}}" selected>Chọn</option>
                        <input min=0 id="changeDayInput_{{$item->id}}" type="number" style="width:100%;display: none;" id="inputValue_{{$item->id}}" placeholder="số tháng"/>
                    @else
                        <option changeDay="yes" value="null">Có BH</option>
                        <input  min=0 id="changeDayInput_{{$item->id}}" type="number" style="width:100%;display: none;" id="inputValue_{{$item->id}}" placeholder="số tháng"/>
                    @endif
                </select>

            </td>

            <td class="list_td_command">
                <a href="{{route('admin.'.$labelRoute.'.edit',['id'=>$item->id])}}" >Sửa</a>
            </td>
        </tr>
    @endforeach
</table>
@include('admin.components.scripts.list_content_table')
<script>
    $(".choose-warranty").on('change',function(){
        var id = $(this).attr("data_id");
        var _token = "{{csrf_token()}}";
        var gate = "{{route('admin.product.modify.warranty')}}";
        var choosen_warranty = $(this).val();
        if(choosen_warranty === null || choosen_warranty === "NOWA" || choosen_warranty === "null"){
            var data= {
                warranty:choosen_warranty,
                id:id,
                _token:_token,
            }
            sendmodifyWarranty(id,gate,data);
        }
        var changeDay = $(this).find('option:selected').attr("changeDay");

        var changeDayInput = $("#changeDayInput_" + id);
        console.log(changeDayInput)
        if (changeDay === "yes") {
            changeDayInput.show();
            } else {
            changeDayInput.hide();
            }
        changeDayInput.on('change', function() {
        var valueOfchangeDay = "DM"+String(changeDayInput.val())+"YE";
        var data= {
                warranty:valueOfchangeDay,
                id:id,
                _token:_token,
            }
        sendmodifyWarranty(id,gate,data);
        });
    });

    function sendmodifyWarranty(id,gate,data){
        console.log("ID:", id);
        console.log("Gate:", gate);
        console.log("Data:", data);

        $.ajax({
            url: gate,
            type: "post",
            dataType: "text",
            data:data,
            success: function(data){
                var objectData = JSON.parse(data);
                if(objectData.status =="success"){
                    console.log('update status done');
                        $("#warranty_show_value_"+objectData.id).text(objectData.textChange);
                }
            }
        });
    }
</script>

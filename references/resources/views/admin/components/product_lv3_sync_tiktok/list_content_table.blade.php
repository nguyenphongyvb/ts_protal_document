<table class="list_table" id="list_table" width="100%">
    <tr class="list_row">
        <th class="list_th_title actived_column_sort" data_column="title" data_value="{{isset($listConfig->sorts['title'])?$listConfig->sorts['title']:null}}">
            Chủ đề
        </th>
        <th class="list_th_display actived_column_sort">
            Tiktok C1
        </th>
        <th class="list_th_display actived_column_sort">
            Tiktok C2
        </th>
        <th class="list_th_display actived_column_sort">
            Tiktok C3
        </th>
        <th class="list_th_command">
            Cập Nhật
        </th>
    </tr>
    @foreach($listItems as $item)
        <tr>
            <td class="list_td_title">
                {{$item->title}}
            </td>
            <td class="list_th_display">
                <select style="width:150px" class="sendoC2" id="group_lv2_{{$item->id}}" data_item_id="{{$item->id}}" title="Vui lòng chọn danh mục cấp 1">
                    <option value= "">danh mục 1...</option>
                </select>
            </td>
            <td class="list_th_display">
                <select style="width:150px" class="sendoC3" id="group_lv3_{{$item->id}}" data_item_id="{{$item->id}}" title="Vui lòng chọn danh mục cấp 2">
                    <option value= "">danh mục 2...</option>
                </select>
            </td>
            <td class="list_th_display">
                <select style="width:150px" id="group_lv4_{{$item->id}}" data_item_id="{{$item->id}}" title="Vui lòng chọn danh mục cấp 3">
                    <option value= "">danh mục 3...</option>
                </select>
            </td>
            <td class="list_td_command">
                <button class="saveSync" data_item_id="{{$item->id}}">Lưu Đồng Bộ</button>
            </td>
        </tr>
    @endforeach
</table>
<script>
    $(document).ready(function(){
        //sort items
        var checkKeyword = '{{$listConfig->keyword}}';
        if(!checkKeyword){
            $(".actived_column_sort").each(function(){
                var sort_status = $(this).attr('data_value');
                if(sort_status === "asc")
                    $(this).append('<span class="list_items_sort asc_sort"></span>');
                else if(sort_status === "desc")
                    $(this).append('<span class="list_items_sort desc_sort"></span>');
                else
                    $(this).append('<span class="list_items_sort no_sort"></span>');
            });

            $(".actived_column_sort").on('click', function(){
                var sortColumn = $(this).attr('data_column');
                if($(this).attr('data_value') == "asc")
                    var sortValue = "desc";
                else if($(this).attr('data_value') == "desc")
                    var sortValue = "";
                else
                    var sortValue = "asc";
                var _token = "{{csrf_token()}}";
                var gate = "{{route('admin.'.$labelRoute.'.filter')}}";

                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data:{
                        sortColumn:sortColumn,
                        sortValue:sortValue,
                        _token:_token,
                    },
                    success: function(data){
                        var objectData = JSON.parse(data);
                        $("#list_data_board").html(objectData.html)
                    }
                });
            });
        }

        let c2Options = ``;
        tiktokC1Json.forEach(function(value, key){
            let fullNameArr = value.local_display_name.split("|");
            c2Options += `<option value= "`+ value.id +`">`+ fullNameArr[fullNameArr.length -1] +`</option>`;
        });
        $(".sendoC2").append(c2Options);
        $(".sendoC2").on("change", function(){
            let suffix = $(this).attr("data_item_id");
            let lv3Dom = $("#group_lv3_" + suffix);
            let lv4Dom = $("#group_lv4_" + suffix);

            lv3Dom.html(`<option value= "">danh mục 2...</option>`);
            lv4Dom.html(`<option value= "">danh mục 3...</option>`);

            let tiktok_lv1_id = $(this).val();
            let c3FilterByC2Json = tiktokC2Json.filter(function(c3){
                return c3.parent_id == tiktok_lv1_id;
            });

            c3Options = ``;
            c3FilterByC2Json.forEach(function(value, key){
                let fullNameArr = value.local_display_name.split("|");
                c3Options += `<option value= "`+ value.id +`">`+ fullNameArr[fullNameArr.length -1] +`</option>`;

            });
            lv3Dom.append(c3Options);
        });
        $(".sendoC3").on("change", function(){
            let suffix = $(this).attr("data_item_id");
            let lv4Dom = $("#group_lv4_" + suffix);

            lv4Dom.html(`<option value= "">danh mục 3...</option>`);

            let tiktok_lv2_id = $(this).val();
            let c4FilterByC2Json = tiktokC3Json.filter(function(c4){
                return c4.parent_id == tiktok_lv2_id;
            });

            c4Options = ``;
            c4FilterByC2Json.forEach(function(value, key){
                let fullNameArr = value.local_display_name.split("|");
                c4Options += `<option value= "`+ value.id +`">`+ fullNameArr[fullNameArr.length -1] +`</option>`;

            });
            lv4Dom.append(c4Options);
        });
        $(".saveSync").on("click", function(){
            preventEventLayer();

            let suffix = $(this).attr("data_item_id");
            let lv2Dom = $("#group_lv2_" + suffix);
            let lv3Dom = $("#group_lv3_" + suffix);
            let lv4Dom = $("#group_lv4_" + suffix);

            lv2Dom.removeClass("form_alert");
            lv3Dom.removeClass("form_alert");
            lv4Dom.removeClass("form_alert");

            sendoLv2Id = lv2Dom.val();
            sendoLv3Id = lv3Dom.val();
            sendoLv4Id = lv4Dom.val();

            if(!sendoLv2Id){
                lv2Dom.addClass("form_alert");
                closePreventEventLayer();
            }
            else if(!sendoLv3Id){
                lv3Dom.addClass("form_alert");
                closePreventEventLayer();
            }
            else if(!sendoLv4Id){
                lv4Dom.addClass("form_alert");
                closePreventEventLayer();

            }else{
                var direction = $(this).attr("data_direction");

                var _token = "{{csrf_token()}}";
                var gate = "{{route('admin.'.$labelRoute.'.sync',['id' => $item->id])}}";

                var formData = new FormData($("#modify_item_form")[0]);
                formData.append("_token",_token);
                formData.append("productLv3Id",suffix);
                formData.append("tiktokLv1Id",sendoLv2Id);
                formData.append("tiktokLv2Id",sendoLv3Id);
                formData.append("tiktokLv3Id",sendoLv4Id);

                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data:formData,
                    processData: false,
                    contentType: false,
                    success: function(data){
                        var dataObj = JSON.parse(data);
                        console.log(dataObj);
                        if(dataObj.errors){
                            failedChange("Có lỗi sảy ra, vui lòng xem lại!");
                            $.each(dataObj.errors, function(key,value){
                                $("<div class='form_alert'>"+ value +"</div>").insertAfter("#"+key);
                            });
                        }
                        else{
                            successedChange("Đã lưu thành công!");
                        }
                        closePreventEventLayer();
                    }
                });
            }
        });

        tiktokSyncWithGroupLv3s.forEach(function(value, key){
            let suffix = value.product_lv3_id;
            let lv2Dom = $("#group_lv2_" + suffix);
            let lv3Dom = $("#group_lv3_" + suffix);
            let lv4Dom = $("#group_lv4_" + suffix);
            $('#group_lv2_'+ suffix +' option[value='+ value.tiktok_lv1_id +']').prop('selected', true).trigger("change");
            $('#group_lv3_'+ suffix +' option[value='+ value.tiktok_lv2_id +']').prop('selected', true).trigger("change");
            $('#group_lv4_'+ suffix +' option[value='+ value.tiktok_lv3_id +']').prop('selected', true).trigger("change");

        });
    });
</script>

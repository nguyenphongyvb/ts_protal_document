<section class="modify_command">
    <a href="javascript:void(0)" id="create_item" data_direction="detail">Tạo</a>
    <a href="javascript:void(0)" id="create_item_exist" data_direction="list">Tạo Và Thoát</a>
    <a href="{{route('admin.'.$labelRoute.'.index')}}">Thoát</a>
</section>
<script>
    $("#create_item, #create_item_exist").on("click", function(){

        preventEventLayer();

        $(".form_alert").remove();

        var direction = $(this).attr("data_direction");

        var _token = "{{csrf_token()}}";
        var gate = "{{route('admin.'.$labelRoute.'.store')}}";
        var formData = new FormData($("#modify_item_form")[0]);
        formData.append("_token",_token);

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
                    if(direction == 'detail')
                        window.location.href = dataObj.link.detail;
                    else if(direction == 'list')
                        window.location.href = dataObj.link.list;
                }
                closePreventEventLayer();
            }
        });
    });
</script>

<div id="list_destroy_warn_trans" class="list_destroy_warn_trans">
    <div class="list_destroy_warn_board">
        <div class="list_destroy_warn_header">
            Cảnh Báo Xóa
        </div>
        <div class="list_destroy_warn_body">
            Bạn có chắc chắn muốn xóa?
        </div>
        <div class="list_destroy_warn_command">
            <button type="button" id="list_destroy_warn_deploy" class="list_destroy_warn_deploy" data_id="{{$items['id_array']}}" data_route="{{$items['route']}}">Đồng ý</button>
            <button type="button" id="list_destroy_warn_cancel" class="list_destroy_warn_cancel">Hủy</button>
        </div>        
    </div>
</div>
<script>
    $("#list_destroy_warn_cancel").on("click",function(e){
        $("#list_destroy_warn_trans").remove();
    });
    $("#list_destroy_warn_deploy").on("click",function(e){
        preventEventLayer();
        var id = $(this).attr("data_id");
        var _token = "{{csrf_token()}}";
        var gate = $(this).attr("data_route");
        if(id){
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:{
                    id:id,
                    _token:_token,
                },
                success: function(data){
                    var objectData = JSON.parse(data);
                    $("#list_data_board").html(objectData.html);
                    $("#list_destroy_warn_trans").remove();
                    closePreventEventLayer();
                }
            });
        }

    });
</script>
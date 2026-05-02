<div class="content_header">
    <h2 class="content_header_title">{{$pageInfo['header']}}</h2>
    <span class="list_limit_box">
        <select name="list_limit" id="list_limit">
            <option value="10">10</option>
            <option value="20">20</option>
            <option value="30">30</option>
            <option value="40">40</option>
            <option value="50">50</option>
        </select>
    </span>
</div>
<script>
    $(document).ready(function(){
        $("#list_limit option[value={{$listConfig->limit}}]").attr("selected","selected");

        $("#list_limit").on("change",function(){
            var limit = $("#list_limit").val();
            var _token = "{{csrf_token()}}";
            var gate = "{{route('admin.'.$labelRoute.'.filter')}}";

            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:{
                    limit:limit,
                    _token:_token,
                },
                success: function(data){
                    var objectData = JSON.parse(data);
                    $("#list_data_board").html(objectData.html)
                }
            });
        });
    });
</script>

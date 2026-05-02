<script>
    $(document).ready(function(){
        $("#list_filter_search_button").on("click",function(){
            var keyword = $("#list_filter_search_input").val();
            var keyword_search = "enable";
            var _token = "{{csrf_token()}}";
            var gate = "{{route('admin.'.$labelRoute.'.filter')}}";
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:{
                    keyword_search: keyword_search,
                    keyword:keyword,
                    _token:_token,
                },
                success: function(data){
                    var objectData = JSON.parse(data);
                    $("#list_data_board").html(objectData.html)
                }
            });
        });
        $("#list_filter_search_input").on('keypress', function(e){
            if(e.keyCode === 13){
                $("#list_filter_search_button").click();
            }
        });

        changeGroupList('list_filter_group_lv1');
        changeGroupList('list_filter_group_lv2');

        $("#list_filter_group_lv1, #list_filter_group_lv2, #list_filter_group_lv3").on("change",function(){
            var groups = {
                        'lv1':$("#list_filter_group_lv1").val(),
                        'lv2':$("#list_filter_group_lv2").val(),
                        'lv3':$("#list_filter_group_lv3").val(),
                    };
            groups = JSON.stringify(groups);

            var _token = "{{csrf_token()}}";
            var gate = "{{route('admin.'.$labelRoute.'.filter')}}";
        
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:{
                    groups: groups,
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

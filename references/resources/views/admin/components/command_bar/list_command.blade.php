<section class="list_command">
    <a href="{{route('admin.'.$labelRoute.'.create')}}">Thêm mới</a>
    <a href="javascript:void(0)" id="list_item_destroy_warn">Xóa Hết</a>
    <a href="javascript:void(0)" id="change_status_items_all" class="change_status_items_all" data_command="on">Hiện Hết</a>
</section>


<script>
    $(document).ready(function(){
        //all delete warn
        $("#list_item_destroy_warn").on('click',function(){
            var id_arr = "";
            var listItem = $("#list_data_board").find("input.check_item:checked");
            listItem.each(function(){
                var id = $(this).attr("data_id");
                id_arr += "|" + id;
            });
            if(id_arr)
                id_arr = id_arr.slice(1);

            var id = id_arr;
            var _token = "{{csrf_token()}}";
            var gate = "{{route('admin.'.$labelRoute.'.destroy.warn')}}";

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
                    $("body").append(objectData.html)
                }
            });
        });

        //Change status
        $("#change_status_items_all").on('click',function(){
            //insert layer
            preventEventLayer();

            var commandNode = $(this);
            var listItems =  $("#list_table").find(".change_status_items");

            var command = $(this).attr("data_command");
            var id = "";
            //get id and mart checkboxes
            listItems.each(function(){
                if(command === "on"){
                    if(!$(this).is(":checked")){
                        $(this).click();
                        id += "-" + $(this).attr("data_id");
                    }
                }
                else if(command === "off"){
                    if($(this).is(":checked")){
                        $(this).click();
                        id += "-" + $(this).attr("data_id");
                    }
                }
            });
            if(id){
                id = id.substring(1);
            }
            var _token = "{{csrf_token()}}";
            var gate = "{{route('admin.'.$labelRoute.'.modify.status')}}";
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:{
                    command:command,
                    id:id,
                    _token:_token,
                },
                success: function(data){
                    //changestate
                    if(command === "on"){
                        commandNode.attr("data_command","off");
                        commandNode.html('Ẩn Hết');
                    }
                    else if(command === "off"){
                        commandNode.attr("data_command","on");
                        commandNode.html('Hiện Hết');
                    }
                    closePreventEventLayer();
                    // var objectData = JSON.parse(data);
                    // if(objectData.status =="success"){
                    //     console.log("updated");
                    // }
                }
            });
        });
    });

</script>

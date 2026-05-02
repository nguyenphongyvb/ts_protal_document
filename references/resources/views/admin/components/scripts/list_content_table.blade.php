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

        //Select All Items
        $("#check_all_items").on('click', function(){
            if($(this).is(":checked"))
                var commandCheck = "checked_all";
            else
                var commandCheck = "unchecked_all";
            $("#list_table").find('.check_item').each(function(){
                if(commandCheck === "checked_all"){
                    if(!$(this).is(":checked")){
                        $(this).click();
                    }
                }
                else if(commandCheck === "unchecked_all"){
                    if($(this).is(":checked")){
                        $(this).click();
                    }
                }
            });
        });

        //Change status
        $(".change_status_items").on('click',function(){
            if($(this).is(":checked")){
                var command = "on";
            }else{
                var command = "off";
            }
            var id = $(this).attr('data_id');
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
                    var objectData = JSON.parse(data);
                    if(objectData.status =="success"){
                        console.log("updated");
                    }
                }
            });
        });

        //Destroy item warn
        $(".list_item_destroy_warn").on('click',function(){
            var id = $(this).attr("data_id");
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
    });

    // change taxproduct
    $(".choose-product-tax").on('change',function(){
        var id = $(this).attr("data_id");
        var _token = "{{csrf_token()}}";
        var gate = "{{route('admin.product.modify.taxproduct')}}";
        var tax_product_code = $(this).val();
        $.ajax({
            url: gate,
            type: "post",
            dataType: "text",
            data:{
                tax_product_code:tax_product_code,
                id:id,
                _token:_token,
            },
            success: function(data){
                var objectData = JSON.parse(data);
                if(objectData.status =="success"){
                    console.log('update tax done');
                }
            }
        });

        });
    // change warrantyproduct



</script>

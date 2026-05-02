@if($paging->totalPages>1)
    <div class="paging_command" id="paging_command" data_active_page ="{{$paging->activePage}}">
        <button type="button" class="paging_command_button" data_page="1">
            <img src="/assets/admin/images/svg/chevron-double-left-white.svg">
        </button>
        <button type="button" class="paging_command_button" data_page="{{$paging->previousPage}}">
            <img src="/assets/admin/images/svg/chevron-left-white.svg">
        </button>
        @for ($i = $paging->minPage; $i <= $paging->maxPage; $i++)
            @if($i == $paging->activePage)
                <button type="button" class="paging_command_button actived" data_page="{{$i}}">{{$i}}</button>
            @else
                <button type="button" class="paging_command_button" data_page="{{$i}}">{{$i}}</button>
            @endif
        @endfor
        <button type="button" class="paging_command_button" data_page="{{$paging->nextPage}}">
            <img src="/assets/admin/images/svg/chevron-right-white.svg">
        </button>
        <button type="button" class="paging_command_button" data_page="{{$paging->totalPages}}">
            <img src="/assets/admin/images/svg/chevron-double-right-white.svg">
        </button>
    </div>
    <script>
        $(document).ready(function(){
            $(".paging_command_button").on("click",function(){
                var active_page = $(this).attr("data_page");
                var _token = "{{csrf_token()}}";
                var gate = "{{route('admin.'.$labelRoute.'.filter')}}";
                $.ajax({
                    url: gate,
                    type: "post",
                    dataType: "text",
                    data:{
                        active_page:active_page,
                        _token:_token,
                    },
                    success: function(data){
                        var objectData = JSON.parse(data);
                        console.log(objectData);
                        $("#list_data_board").html(objectData.html)
                        window.scrollTo(0,0);
                    }
                });
            });
        });
    </script>
@endif

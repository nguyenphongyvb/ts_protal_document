<section class="list_filter_box">
    <div class="list_filter_search">
        <input type="text" class="list_filter_search_input" id="list_filter_search_input" name="list_search" placeholder="nhập từ khóa..." value="{{$listConfig->keyword}}">
        <button type="button" class="list_filter_search_button" id="list_filter_search_button">Tìm</button>
    </div>
    <?php
        $stateGroups = array(
            array('value' => 1, 'name' => 'Chờ xác nhận'),
            array('value' => 2, 'name' => 'Đã xác nhận'),
            array('value' => 3, 'name' => 'Đang giao'),
            array('value' => 4, 'name' => 'Hoàn tất'),
            array('value' => 9, 'name' => 'Đã hủy')
        );
    ?>

    <div class="list_filter_group">
        <select name="list_filter_group_lv1" id="list_filter_group_lv1">
            <option value= "">Group Lv1...</option>
            @foreach($stateGroups as $state)
                @if(isset($listConfig->groups['lv1']))
                    @if($listConfig->groups['lv1'] == $state['value'])
                        <option value="{{$state['value']}}" selected>{{$state['name']}}</option>
                    @else
                        <option value="{{$state['value']}}">{{$state['name']}}</option>
                    @endif
                @else
                    <option value="{{$state['value']}}">{{$state['name']}}</option>
                @endif
            @endforeach
        </select>
    </div>
</section>
@include('admin.components.scripts.list_filter')

<section class="list_filter_box">
    <div class="list_filter_search">
        <input type="text" class="list_filter_search_input" id="list_filter_search_input" name="list_search" placeholder="nhập từ khóa..." value="{{$listConfig->keyword}}">
        <button type="button" class="list_filter_search_button" id="list_filter_search_button">Tìm</button>
    </div>
    @if(isset($groupLv1s))
        <div class="list_filter_group">
            <select name="list_filter_group_lv1" id="list_filter_group_lv1" data_child="list_filter_group_lv2">
                <option value= "">Group Lv1...</option>
                @foreach($groupLv1s as $groupLv1)
                    @if(isset($listConfig->groups['lv1']))
                        @if($listConfig->groups['lv1'] == $groupLv1->id_kiotviet)
                            <option value="{{$groupLv1->id_kiotviet}}" selected >{{$groupLv1->title}}</option>
                        @else
                            <option value="{{$groupLv1->id_kiotviet}}">{{$groupLv1->title}}</option>
                        @endif
                    @else
                        <option value="{{$groupLv1->id_kiotviet}}">{{$groupLv1->title}}</option>
                    @endif
                @endforeach
            </select>
        </div>
    @endif
    @if(isset($groupLv2s))
        <div class="list_filter_group">
            <select name="list_filter_group_lv2" id="list_filter_group_lv2" data_child="list_filter_group_lv3">
                <option value= "">Group Lv2...</option>
                @foreach($groupLv2s as $groupLv2)
                    @if(isset($listConfig->groups['lv2']))
                        @if($listConfig->groups['lv2'] == $groupLv2->id_kiotviet)
                            <option value="{{$groupLv2->id_kiotviet}}" data_parent="{{$groupLv2->id_kiotviet_lv1}}" selected >{{$groupLv2->title}}</option>
                        @else
                            <option value="{{$groupLv2->id_kiotviet}}" data_parent="{{$groupLv2->id_kiotviet_lv1}}">{{$groupLv2->title}}</option>
                        @endif
                    @else
                        <option value="{{$groupLv2->id_kiotviet}}" data_parent="{{$groupLv2->id_kiotviet_lv1}}">{{$groupLv2->title}}</option>
                    @endif
                @endforeach
            </select>
        </div>
    @endif
    @if(isset($groupLv3s))
        <div class="list_filter_group">
            <select name="list_filter_group_lv3" id="list_filter_group_lv3">
                <option value= "">Group Lv3...</option>
                @foreach($groupLv3s as $groupLv3)
                    @if(isset($listConfig->groups['lv3']))
                        @if($listConfig->groups['lv3'] == $groupLv3->id_kiotviet)
                            <option value="{{$groupLv3->id_kiotviet}}" data_parent="{{$groupLv3->id_kiotviet_lv2}}" selected >{{$groupLv3->title}}</option>
                        @else
                            <option value="{{$groupLv3->id_kiotviet}}" data_parent="{{$groupLv3->id_kiotviet_lv2}}">{{$groupLv3->title}}</option>
                        @endif
                    @else
                        <option value="{{$groupLv3->id_kiotviet}}" data_parent="{{$groupLv3->id_kiotviet_lv2}}">{{$groupLv3->title}}</option>
                    @endif
                @endforeach
            </select>
        </div>
    @endif
</section>
@include('admin.components.custompricescripts.list_filter')

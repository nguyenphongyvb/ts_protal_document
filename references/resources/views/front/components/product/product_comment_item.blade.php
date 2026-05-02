<div class="comment_item_label">
    <div class="comment_item_label_image">
        @if($comment->user->social_img)
            <img
                width="48px" style="aspect-ratio : 1 / 1;"
                src="{{$comment->user->social_img}}"
                alt="{{$comment->user->last_name}} {{$comment->user->first_name}}"
            />
        @elseif($comment->user->image)
        @if(strpos($comment->user->image,'googleusercontent') !== false)
            <img style="border-radius:50%"
                width="48px" style="aspect-ratio : 1 / 1;"
                src="{{$comment->user->image}}"
                alt="{{$comment->user->image}} {{$comment->user->first_name}}"
            />
            @else
            <img
                    loading="lazy"
                    width="48px" style="aspect-ratio : 1 / 1;"
                    src="/upload/images/user/thumb/{{$comment->user->image}}"
                    alt="{{$comment->user->last_name}} {{$comment->user->first_name}}" />
            @endif
        @else
            {{substr($comment->user->last_name, 0, 1)}}{{substr($comment->user->first_name, 0, 1)}}
        @endif
    </div>
    <div class="comment_item_label_group">
        <div class="comment_item_label_name">
            {{$comment->user->last_name}} {{$comment->user->first_name}}
            @if(auth::check())
                @if($comment->user->id === auth::user()->id)
                <span class="comment_add_label_extra">You</span>
                @endif
            @endif
        </div>
        <div class="comment_item_label_date_time">
            {{date("d-m-Y H:i:s", strtotime($comment->created_at))}}
        </div>
    </div>
    @if(auth::check())
    <div class="comment_item_label_commands">
        @if(auth::user()->id === $comment->user->id || Auth::user()->unlock('102'))
            <a href="javascript:void(0)" class="comment_item_label_delete" data_parent_comment_id="{{$comment->id}}" data_user_id="{{$comment->user->id}}">Xóa</a>
            <a href="javascript:void(0)" class="comment_item_label_edit" data_parent_comment_id="{{$comment->id}}" data_user_id="{{$comment->user->id}}">Sửa</a>
        @endif
        <a href="javascript:void(0)" class="comment_item_label_reply" data_parent_comment_id="{{$comment->id}}">Trả lời</a>
    </div>
    @endif
</div>
<div class="comment_item_message" id="comment_item_message_{{$comment->id}}" data_message="{{$comment->message}}">
    {{$comment->message}}
</div>
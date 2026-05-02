<section class="comment_comtainer">
    <div class="comment_header">Bình Luận</div>
    <hr>
    @if(auth::check())
    <div class="comment_add">
        <div class="comment_add_label">
            <div class="comment_add_label_image">
                @if(auth::user()->social_img)
                    <img style="border-radius:50%"
                        width="48px" style="aspect-ratio : 1 / 1;"
                        src="{{auth::user()->social_img}}"
                        alt="{{auth::user()->last_name}} {{auth::user()->first_name}}"
                    />
                @elseif(auth::user()->image)
                    @if(strpos(Auth::user()->image,'googleusercontent') !== false)
                    <img style="border-radius:50%"
                        width="48px" style="aspect-ratio : 1 / 1;"
                        src="{{auth::user()->image}}"
                        alt="{{auth::user()->last_name}} {{auth::user()->first_name}}"
                    />
                    @else
                    <img
                        style="border-radius:50%"
                        width="48px" style="aspect-ratio : 1 / 1;"
                        src="/upload/images/user/thumb/{{auth::user()->image}}"
                        alt="{{auth::user()->last_name}} {{auth::user()->first_name}}"
                    />
                    @endif
                @else
                    {{substr(auth::user()->last_name,0,1)}}{{substr(auth::user()->first_name,0,1)}}
                @endif
            </div>
        </div>
        <div class="comment_add_info">
            <div class="comment_add_label_name">
                {{auth::user()->last_name}} {{auth::user()->first_name}} <span class="comment_add_label_extra">You</span>
            </div>
            <form class="comment_add_form" id="comment_add_new_form">
                <textarea id="comment_add_new_message" name="message" rows="3" placeholder="nhập bình luận..."></textarea>
                <button id="comment_add_new_submit" class="comment_add_submit" type="button">Gửi</button>
            </form>
        </div>
    </div>
    @else
    <div class="comment_add">
        <div class="comment_add_label">
            <div class="comment_add_label_image">
                NA
            </div>
        </div>
        <div class="comment_add_info">
            <div class="comment_add_label_name">
                Nguyễn Văn A <span class="comment_add_label_extra">You</span>
            </div>
            <form class="comment_add_form">
                <textarea name="message" rows="3" placeholder="nhập bình luận..."></textarea>
                <button class="comment_add_submit" type="button">Gửi</button>
                <div class="protected_auth" data-bs-toggle="modal" data-bs-target="#loginFormPopup">
                </div>
            </form>
        </div>
    </div>
    @endif
    <div class="comment_box_results" id="comment_box_results">
        @foreach($product->comments as $comment)
        <div class="comment_item comment_item_lv1" data_comment_id="{{$comment->id}}">
            @include("front.components.product.product_comment_item")
            @if(count($comment->children))
            <div class="comment_items_lv2">
                @foreach($comment->children as $comment)
                <div class="comment_item" data_comment_id="{{$comment->id}}">
                    @include("front.components.product.product_comment_item")
                </div>
                @endforeach
            </div>
            @endif
        </div>
        @endforeach
    </div>
</section>

@if(auth::check())
        <script>
            var currentUserName = '{{auth::user()->last_name}} {{auth::user()->first_name}} <span class="comment_add_label_extra">You</span>';
            var currentUserId = '{{auth::user()->id}}';
            var isAdminUser = '{{Auth::user()->unlock("102")}}';

        </script>
    @if(auth::user()->social_img)
        <script>
            var userAvatar= '<img style="border-radius:50%" src="{{auth::user()->social_img}}" />';
        </script>
    @elseif(auth::user()->image)
    @if(strpos(Auth::user()->image,'googleusercontent') !== false)
    <script>
        var userAvatar = '<img style="border-radius:50%" src="{{auth::user()->image}}" />';
    </script>
        @else
        <script>
            var userAvatar = '<img style="border-radius:50%" src="/upload/images/user/thumb/{{auth::user()->image}}" />';
        </script>
        @endif
    @else
        <script>
            var userAvatar = '{{substr(auth::user()->last_name,0,1)}}{{substr(auth::user()->first_name,0,1)}}';
        </script>
    @endif
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        $("#comment_add_new_message").on("keyup", function(){
            if($(this).val() === ''){
                $("#comment_add_new_submit").prop("disabled", true);
            }else{
                $("#comment_add_new_submit").prop("disabled", false);
            }
        });
        $("#comment_add_new_message").trigger("keyup");


        $("#comment_add_new_submit").on("click", function(){
            preventEventLayer();
            let commentData = {
                type: "product",
                item_id: "{{$product->id}}"
            }

            let _token = "{{csrf_token()}}";
            let gate = "{{route('front.comment.addnew')}}";
            var formData = new FormData($("#comment_add_new_form")[0]);
            formData.append("_token",_token);
            for(const [key,value] of Object.entries(commentData)){
                formData.append(key, value);
            }
            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:formData,
                processData: false,
                contentType: false,
                success: function(data){
                    var dataObj = JSON.parse(data);
                    if(dataObj.error){
                        closePreventEventLayer();
                        return;
                    }
                    let htmlCommentDom = appendLv1CommentToCommentResults(dataObj);
                    $("#comment_box_results").prepend(htmlCommentDom);
                    replyComment($(".comment_item_lv1").eq(0));
                    editComment($(".comment_item_lv1").eq(0));
                    deleteComment($(".comment_item_lv1").eq(0));
                    $("#comment_add_new_message").val('');
                    $("#comment_add_new_message").trigger("keyup");
                    closePreventEventLayer();
                }
            });
        });
        function appendLv1CommentToCommentResults(dataObj){
            return `
                <div class="comment_item comment_item_lv1" data_comment_id="`+ dataObj.newComment.id +`" data_user_id="`+ currentUserId +`">
                    <div class="comment_item_label">
                        <div class="comment_item_label_image">
                            `+ userAvatar +`
                        </div>
                        <div class="comment_item_label_group">
                            <div class="comment_item_label_name">
                                `+ currentUserName +`
                            </div>
                            <div class="comment_item_label_date_time">
                                `+ formatTime(dataObj.newComment.created_at) +`
                            </div>
                        </div>
                        <div class="comment_item_label_commands">
                            `+ isValidModifyContent(dataObj) +`
                            <a href="javascript:void(0)" class="comment_item_label_reply" data_parent_comment_id="`+ dataObj.newComment.id +`">Trả lời</a>
                        </div>
                    </div>
                    <p class="comment_item_message" id="comment_item_message_`+ dataObj.newComment.id +`" data_message="`+ dataObj.newComment.message +`">
                        `+ dataObj.newComment.message +`
                    </p>
                </div>
            `;
            return 
        }

        function isValidModifyContent(dataObj){
            if(parseInt(dataObj.newComment.user_id) === parseInt(currentUserId) || isAdminUser){
                return `
                    <a href="javascript:void(0)" class="comment_item_label_delete" data_parent_comment_id="`+ dataObj.newComment.id +`" data_user_id="`+ dataObj.newComment.user_id +`">Xóa</a>
                    <a href="javascript:void(0)" class="comment_item_label_edit" data_parent_comment_id="`+ dataObj.newComment.id +`" data_user_id="`+ dataObj.newComment.user_id +`">Sửa</a>
                `;
            }
            return ``;
        }
        function appendLv2CommentToCommentResults(dataObj){
            return `
                <div class="comment_item" data_comment_id="`+ dataObj.newComment.id +`">
                    <div class="comment_item_label">
                        <div class="comment_item_label_image">
                            `+ userAvatar +`
                        </div>
                        <div class="comment_item_label_group">
                            <div class="comment_item_label_name">
                                `+ currentUserName +`
                            </div>
                            <div class="comment_item_label_date_time">
                                `+ formatTime(dataObj.newComment.created_at) +`
                            </div>
                        </div>
                        <div class="comment_item_label_commands">
                            `+ isValidModifyContent(dataObj) +`
                            <a href="javascript:void(0)" class="comment_item_label_reply" data_parent_comment_id="`+ dataObj.newComment.id +`">Trả lời</a>
                        </div>
                    </div>
                    <p class="comment_item_message" id="comment_item_message_`+ dataObj.newComment.id +`" data_message="`+ dataObj.newComment.message +`">
                        `+ dataObj.newComment.message +`
                    </p>
                </div>
            `;
        }

        $(".comment_item_lv1").each(function(){
            replyComment($(this));
            editComment($(this));
            deleteComment($(this));

        })


        function replyComment(lv1Dom){
            lv1Dom.on("click", "a.comment_item_label_reply", function(event){
                let originDom = $(event.delegateTarget);
                let currentDom = $(event.currentTarget);
                let comment_id = originDom.attr("data_comment_id");
                if(!$("#comment_reply_"+ comment_id).length){
                    let htmlComment = `
                        <div class="comment_reply" data_comment_id="`+ comment_id +`" id="comment_reply_`+ comment_id +`">
                            <div class="comment_reply_label">
                                <div class="comment_reply_label_image">
                                    `+ userAvatar +`
                                </div>
                            </div>
                            <div class="comment_reply_info">
                                <form class="comment_reply_form" id="comment_reply_new_form_`+ comment_id +`">
                                    <textarea id="comment_reply_new_message_`+ comment_id +`" name="message" rows="3" placeholder="nhập bình luận..."></textarea>
                                    <button id="comment_reply_new_submit_`+ comment_id +`" class="comment_reply_submit" type="button">Gửi</button>
                                </form>
                            </div>
                        </div>
                    `;
                    originDom.append(htmlComment);
                    updateValueLength("textarea");
                    $("#comment_reply_new_message_"+ comment_id).on("keyup", function(){
                        if($(this).val() === ''){
                            $("#comment_reply_new_submit_"+ comment_id).prop("disabled", true);
                        }else{
                            $("#comment_reply_new_submit_"+ comment_id).prop("disabled", false);
                        }
                    });
                    $("#comment_reply_new_message_"+ comment_id).trigger("keyup");

                    $("#comment_reply_new_submit_"+ comment_id).on("click", function(){
                        preventEventLayer();
                        let commentData = {
                            type: "product",
                            item_id: "{{$product->id}}",
                            parent_id: comment_id
                        }

                        let _token = "{{csrf_token()}}";
                        let gate = "{{route('front.comment.addnew')}}";
                        var formData = new FormData($("#comment_reply_new_form_"+ comment_id)[0]);
                        formData.append("_token",_token);
                        for(const [key,value] of Object.entries(commentData)){
                            formData.append(key, value);
                        }
                        $.ajax({
                            url: gate,
                            type: "post",
                            dataType: "text",
                            data:formData,
                            processData: false,
                            contentType: false,
                            success: function(data){
                                var dataObj = JSON.parse(data);
                                if(dataObj.error){
                                    closePreventEventLayer();
                                    return;
                                }
                                let htmlCommentDom = appendLv2CommentToCommentResults(dataObj);
                                if(!originDom.find(".comment_items_lv2").length){
                                    originDom.append(`<div class="comment_items_lv2"></div>`);
                                }

                                originDom.find(".comment_items_lv2").prepend(htmlCommentDom);
                                $("#comment_reply_"+ comment_id).remove();
                                
                                closePreventEventLayer();
                            }
                        });
                    });
                }

            });
        }
        function editComment(lv1Dom){
            lv1Dom.on("click", "a.comment_item_label_edit", function(event){

                let currentDom = $(event.currentTarget);
                let parentDom = currentDom.closest('.comment_item');
                let comment_id = parentDom.attr("data_comment_id");
                let user_id = currentDom.attr("data_user_id");
                let messageID = "comment_item_message_" + comment_id;
                let message  = $("#"+messageID).attr("data_message");
                if(parseInt(user_id) === parseInt(currentUserId) || isAdminUser){
                    
                    $("#"+messageID).html(`
                        <form class="comment_item_form" id="comment_item_form_`+ comment_id +`">
                            <textarea name="message" rows="4">`+ message +`</textarea>
                            <div class="comment_item_form_commands">
                                <button type="button" id="comment_item_form_submit_`+ comment_id +`">lưu</button>
                                <button type="button" id="comment_item_form_cancel_`+ comment_id +`"">hủy</button>
                            </div>
                        </form>
                    `);
                    updateValueLength("textarea");
                    $("#comment_item_form_cancel_"+ comment_id).on("click", function(event){
                        $("#"+messageID).html(message);
                    });
                    $("#comment_item_form_submit_"+ comment_id).on("click", function(event){
                        preventEventLayer();

                        let ratingData = {
                            comment_id: comment_id,
                            old_message: message
                        }
                        let _token = "{{csrf_token()}}";
                        let gate = "{{route('front.comment.update')}}";
                        let formData = new FormData($("#comment_item_form_"+ comment_id)[0]);
                        formData.append("_token",_token);
                        for(const [key,value] of Object.entries(ratingData)){
                            formData.append(key, value);
                        }
                        $.ajax({
                            url: gate,
                            type: "post",
                            dataType: "text",
                            data:formData,
                            processData: false,
                            contentType: false,
                            success: function(data){
                                var dataObj = JSON.parse(data);
                                if(dataObj.error){
                                    closePreventEventLayer();
                                    return;
                                }
                                
                                $("#"+messageID).html(dataObj.target_comment.message);
                                $("#"+messageID).attr("data_message", dataObj.target_comment.message);
                                closePreventEventLayer();
                            }
                        });
                    });
                }
            });
        }

        function deleteComment(lv1Dom){
            lv1Dom.on("click", "a.comment_item_label_delete", function(event){

                let currentDom = $(event.currentTarget);
                let parentDom = currentDom.closest('.comment_item');
                let comment_id = parentDom.attr("data_comment_id");
                let user_id = currentDom.attr("data_user_id");
                if(parseInt(user_id) === parseInt(currentUserId) || isAdminUser){
                    warmHtml =`
                    <div class="warn_container comment_delete_cancel" id="warn_container_comment_delete">
                        <div class="warn_box">
                            <div class="warn_body">Bạn muốn xóa bình luận này?</div>
                            <div class="warn_commands">
                                <button type="button" class="comment_delete_confirm" id="comment_delete_confirm">Đồng ý</button>
                                <button type="button" class="comment_delete_cancel" id="comment_delete_cancel">Hủy</button>
                            </div>
                        </div>
                    </div>
                `;
                $("body").append(warmHtml);
                $("#warn_container_comment_delete").on("click", function(event){
                        if($(event.target).hasClass("comment_delete_cancel")){
                            $("#warn_container_comment_delete").remove();
                        }
                    })
                $("#comment_delete_confirm").on("click", function(){
                        preventEventLayer();
                        let commentData = {
                            type: "product",
                            comment_id: comment_id
                        }

                        let _token = "{{csrf_token()}}";
                        let gate = "{{route('front.comment.delete')}}";
                        var formData = new FormData;
                        formData.append("_token",_token);
                        for(const [key,value] of Object.entries(commentData)){
                            formData.append(key, value);
                        }
                        $.ajax({
                            url: gate,
                            type: "post",
                            dataType: "text",
                            data:formData,
                            processData: false,
                            contentType: false,
                            success: function(data){
                                var dataObj = JSON.parse(data);
                                if(dataObj.error){
                                    closePreventEventLayer();
                                    return;
                                }

                                if(parentDom.closest(".comment_items_lv2").children(".comment_item").length === 1){
                                    parentDom.closest(".comment_items_lv2").remove();
                                }else{
                                    parentDom.remove();
                                }
                                
                                $("#warn_container_comment_delete").remove();
                                closePreventEventLayer();
                            }
                        });
                });
                }

            });

        }
        function updateValueLength(selector) {
            $(selector).on("keyup", function() {
                let valueLength = $(this).val().length;
                let showLengthDom = $(this).parent().children(".show_textarea_value_length");
                if (showLengthDom.length == 0) {
                    $(this).parent().append(`<div class="show_textarea_value_length"></div>`);
                    showLengthDom = $(this).parent().children(".show_textarea_value_length");
                }
                var inputDescription = $(this).val();
                if (inputDescription.length > 255) {
                var limitedDesctiption = inputDescription.substring(0, 255);
                $(this).val(limitedDesctiption);
                }
                if(valueLength >= 256){
                valueLength = 255;
                }
            showLengthDom.html("<b>" + valueLength + "</b> /255");
            console.log(showLengthDom);
            });
            $(selector).trigger("keyup");
        }
        updateValueLength("textarea");
    });


</script>
@endif
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        lazDisplayComment();
        function lazDisplayComment(){
            let commentDom = $("#comment_box_results").find(".comment_item");
            let numberComments = commentDom.length;
            let showNumber = 3;
            let turnDisplay = 1;
            let lastShowDom = 0;
            if(numberComments > 3){
                commentDom.each(function(){
                    $(this).addClass("hidden_comment_item");
                });

                if(turnDisplay * showNumber < numberComments){
                    upBound = turnDisplay * showNumber;
                }else{
                    upBound = numberComments;
                }

                for(lastShowDom; lastShowDom < upBound; lastShowDom++){
                    commentDom.eq(lastShowDom).removeClass("hidden_comment_item");
                }

                let htmlSeeMore = `
                    <div class="show_more_comments" id="show_more_comments">
                        <span>Xem thêm bình luận</span>
                        <span id="number_comment_hidden">(`+ (numberComments - lastShowDom) +`)</span>
                        <span>...</span>
                        </div>
                `;
                $("#comment_box_results").append(htmlSeeMore);

                $("#show_more_comments").on("click", function(){
                    turnDisplay++;
                    if(turnDisplay * showNumber < numberComments){
                        upBound = turnDisplay * showNumber;
                    }else{
                        upBound = numberComments;
                    }

                    for(lastShowDom; lastShowDom < upBound; lastShowDom++){
                        commentDom.eq(lastShowDom).removeClass("hidden_comment_item");
                    }

                    let restHiddenDisplay = numberComments - upBound;
                    if(restHiddenDisplay){
                        $("#number_comment_hidden").html(`(`+ restHiddenDisplay +`)`);
                    }
                    else{
                        $("#show_more_comments").remove();
                    }
                });
            }
        }
        function updateValueLength(selector) {
            $(selector).on("keyup", function() {
                let valueLength = $(this).val().length;
                let showLengthDom = $(this).parent().children(".show_textarea_value_length");
                if (showLengthDom.length == 0) {
                    $(this).parent().append(`<div class="show_textarea_value_length"></div>`);
                    showLengthDom = $(this).parent().children(".show_textarea_value_length");
                }
                var inputDescription = $(this).val();
                if (inputDescription.length > 255) {
                var limitedDesctiption = inputDescription.substring(0, 255);
                $(this).val(limitedDesctiption);
                }
                if(valueLength >= 256){
                valueLength = 255;
                }
            showLengthDom.html("<b>" + valueLength + "</b> /255");
            console.log(showLengthDom);
            });
            $(selector).trigger("keyup");
        }
        updateValueLength("textarea");
    });
</script>

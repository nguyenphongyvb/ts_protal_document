<div class="product_detail_more_detail_rating">
    <div class="rating_general_info" id="rating_general_info">
        <div class="rating_general_info_total">
            <span>{{number_format((float) $product->averagePoint, 1, '.', '')}}</span>
        </div>
        <div class="rating_general_info_statistic" id="rating_general_info_statistic">
            @foreach($product->separateStarList as $pointItemKey => $pointItem)
            <div class="point_item">
                <div class="label">{{$pointItemKey}}</div>
                <div class="line">
                    <span class="line_percentage" point_data="{{$pointItem['percentage']}}"></span>
                </div>
                <div class="value">{{$pointItem['percentage']}}%</div>
            </div>
            @endforeach
        </div>
    </div>
    <hr>
    <div class="rating_comments_box">
        <div class="rating_comments_box_header">
            <div class="rating_comments_box_title" >
                Tất cả đánh giá (<span id="rating_comments_count">{{$product->totalRating}}</span>)
            </div>
            <div class="rating_comments_box_commands" id="rating_comments_box_commands">
                @if(Auth::check())
                    @if(!$product->doneRating)
                        <button
                            class="button_link"
                            title = "{{$product->title}}"
                            href="javascript:void(0)"
                            id="rating_comments_add"
                            data_type="product"
                            data_item_id="{{$product->id}}"
                            data_item_title="{{$product->title}}"
                            >+ Thêm đánh giá</button>
                    @else
                        <button
                            class="button_link"
                            title = "{{$product->title}}"
                            id="rating_comments_done"
                            data_type="product"
                            data_item_id="{{$product->id}}",
                            data_item_title="{{$product->title}}"
                            data_point="{{$product->doneRating->point}}"
                            data_message="{{$product->doneRating->message}}"
                            > + Thêm đánh giá </button>
                    @endif
                @else
                    <button
                        class="button_link"
                        title = "{{$product->title}}"
                        id="comment_modal_login"
                        data-bs-toggle="modal"
                        data-bs-target="#loginFormPopup">+ Thêm đánh giá</a>
                @endif
            </div>
        </div>
        <div class="rating_comments_box_body" id="rating_comments_box_body">
            @foreach($product->ratings as $rating)
            <div class="rating_comment_item">
                <div class="rating_comment_item_avatar">
                    @if($rating->user->social_img)
                        <img style="border-radius:50%"
                            loading="lazy"
                            width="48px" style="aspect-ratio : 1 / 1;"
                            src="{{$rating->user->social_img}}"
                            alt="{{$rating->user->last_name}} {{$rating->user->first_name}}" />
                    @elseif($rating->user->image)
                    @if(strpos($rating->user->image,'googleusercontent') !== false)
                    <img style="border-radius:50%"
                        width="48px" style="aspect-ratio : 1 / 1;"
                        src="{{$rating->user->image}}"
                        alt="{{$rating->user->image}} {{$rating->user->first_name}}"
                    />
                    @else
                    <img style="border-radius:50%"
                            loading="lazy"
                            width="48px" style="aspect-ratio : 1 / 1;"
                            src="/upload/images/user/thumb/{{$rating->user->image}}"
                            alt="{{$rating->user->last_name}} {{$rating->user->first_name}}" />
                    @endif
                    @else
                        <span>{{substr($rating->user->last_name,0,1)}}{{substr($rating->user->first_name,0,1)}}</span>
                    @endif
                </div>
                <div class="rating_comment_item_info">
                    <div class="rating_comment_item_name">
                        {{$rating->user->last_name}} {{$rating->user->first_name}}
                    </div>
                    <div class="rating_row_group">
                        <div class="rating_comment_item_star_points" point_data="{{$rating->point}}">
                            <span class="rating_comment_item"></span>
                            <span class="rating_comment_item"></span>
                            <span class="rating_comment_item"></span>
                            <span class="rating_comment_item"></span>
                            <span class="rating_comment_item"></span>
                        </div>
                        <div class="rating_comment_item_time">
                            {{date("d/m/Y H:i:s", strtotime($rating->created_at))}}
                        </div>
                    </div>

                    <div
                        class="rating_comment_item_message"
                        id="rating_comment_item_message_{{$rating->id}}"
                        data_message="{{$rating->message}}">
                        {{$rating->message}}
                    </div>
                </div>
                @if(Auth::check())
                    @if(Auth::user()->unlock('102'))
                    <div class="rating_comment_commands">
                        <a 
                            href="javascript:void(0)"
                            class="rating_comment_item_message_edit"
                            dom_data="rating_comment_item_message_{{$rating->id}}"
                            data_id="{{$rating->id}}">sửa</a>
                    </div>
                    @endif
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>
@if(Auth::check())
    <script>
        document.addEventListener( 'DOMContentLoaded', function() {
            $("#rating_comments_add").on("click",function(event){
                preventEventLayer();
                let ratingData = {
                    type: $(this).attr("data_type"),
                    item_id: $(this).attr("data_item_id"),
                    item_title: $(this).attr("data_item_title"),
                }
                gotoRating(ratingData);
                closePreventEventLayer();
            });
            $("#rating_comments_done").on("click",function(event){
                preventEventLayer();
                let ratingData = {
                    type: $(this).attr("data_type"),
                    item_id: $(this).attr("data_item_id"),
                    item_title: $(this).attr("data_item_title"),
                    point: $(this).attr("data_point"),
                    message: $(this).attr("data_message")
                }
                gotoDoneRating(ratingData);
                closePreventEventLayer();
            });
        });
        function gotoRating(ratingData){
            let htmlRatingCommentDom =
            `<div id="rating_` + ratingData.item_id + `" class ="rating_model_container close_rating_comments">
                <div class="rating_modal_box">
                    <div class="rating_modal_body">
                        <div class="rating_results not_rating" id="rating_results_` +ratingData.item_id+ `">
                            <span class="rating_star_item" data_point="1"></span>
                            <span class="rating_star_item" data_point="2"></span>
                            <span class="rating_star_item" data_point="3"></span>
                            <span class="rating_star_item" data_point="4"></span>
                            <span class="rating_star_item" data_point="5"></span>
                        </div>`;
            if(ratingData.point){
                htmlRatingCommentDom += `
                <div class="rating_modal_greeting" id="rating_modal_greeting_` +ratingData.item_id+ `">
                    Cám ơn đánh giá của quý khách.
                </div>`;
            }else{
                htmlRatingCommentDom += `
                <div class="rating_modal_greeting" id="rating_modal_greeting_` +ratingData.item_id+ `">
                    Vui lòng đánh giá sản phẩm.
                </div>`;
            }
            htmlRatingCommentDom += `
                        <form class="rating_comment" id="rating_comment_` +ratingData.item_id+ `">
                            <input name="item_id" type="hidden" value="` + ratingData.item_id + `" />
                            <input name="type" type="hidden" value="` + ratingData.type + `" />
                            <input name="point" type="hidden" value="` + ratingData.point + `" />
                            <textarea
                                name="message"
                                rows="4"
                                placeholder="chân thành lắng nghe mọi ý kiến đóng góp..."></textarea>
                        </form>
                    </div>
                    <div class="rating_modal_footer">
                        <button class="submit_rating_comments">Gửi</button>
                        <button class="close_rating_comments">Đóng</button>
                    </div>
                </div>
            </div>`;
            $("body").append(htmlRatingCommentDom);

            let starResults = $("#rating_results_" +ratingData.item_id).children("span.rating_star_item");
            for(let index = 0; index < ratingData.point; index++){
                if(!starResults.eq(index).hasClass("full_point")){
                    starResults.eq(index).addClass("full_point");
                }
            }

            $("#rating_results_" + ratingData.item_id).on("click", ".rating_star_item", function(event){
                let originDom = $(event.delegateTarget);
                let currentDom = $(event.currentTarget);
                ratingData.point = currentDom.attr("data_point");
                starResults.removeClass("full_point");
                for(let index = 0; index < ratingData.point; index++){
                    if(!starResults.eq(index).hasClass("full_point")){
                        starResults.eq(index).addClass("full_point");
                    }
                }

                if($("#rating_modal_greeting_" + ratingData.item_id).hasClass("alert_no_point")){
                    $("#rating_modal_greeting_" + ratingData.item_id).html("Cám ơn đánh giá của quý khách.")
                    $("#rating_modal_greeting_" + ratingData.item_id).removeClass("alert_no_point")
                }
            });

            $(".rating_model_container").on("click", function(event){
                if($(event.target).hasClass("close_rating_comments")){
                    $("#rating_" + ratingData.item_id).remove();
                }
            }).on("click", ".submit_rating_comments", function(){
                preventEventLayer();
                if(!ratingData.point){
                    $("#rating_modal_greeting_" + ratingData.item_id).html("Vui lòng đánh giá sản phẩm.")
                    if(!$("#rating_modal_greeting_" + ratingData.item_id).hasClass("alert_no_point")){
                        $("#rating_modal_greeting_" + ratingData.item_id).addClass("alert_no_point")
                    }
                    closePreventEventLayer();
                    return;
                }
                let _token = "{{csrf_token()}}";
                let gate = "{{route('front.rating.submit')}}";
                var formData = new FormData($("#rating_comment_" + ratingData.item_id)[0]);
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

                        $("#product_rating").html("");
                        $("#product_rating").append(
                            '<div id="product_rating_stars" class="product_rating_stars done_rating"></div>'
                        );
                        $("#product_rating").append('<div id="product_rating_info" class="product_rating_info"></div>');
                        $("#product_rating_info").html('(' + dataObj.totalRating + ' đánh giá)');
                        for(starType of dataObj.starItemList){
                            switch(starType){
                                case 'full':
                                    $("#product_rating_stars").append('<span class="rating_star full_point"></span>');
                                    break;
                                case 'half':
                                    $("#product_rating_stars").append('<span class="rating_star half_point"></span>');
                                    break;
                                case 'empty':
                                    $("#product_rating_stars").append('<span class="rating_star none_point"></span>');
                                    break;
                            }
                        }

                        $("#rating_" + ratingData.item_id).remove();

                        $("#rating_comments_box_commands").html(`
                            <a href="javascript:void(0)"
                                id="rating_comments_done"
                                data_type="product"
                                data_item_id="`+ ratingData.item_id +`",
                                data_item_title="`+ ratingData.item_title +`"
                                data_point="`+ dataObj.ratings[0].point +`"
                                data_message="`+ dataObj.ratings[0].message +`"
                                > + Thêm đánh giá </a>
                        `);
                        $("#rating_comments_done").on("click",function(event){
                            preventEventLayer();
                            let ratingData = {
                                type: $(this).attr("data_type"),
                                item_id: $(this).attr("data_item_id"),
                                item_title: $(this).attr("data_item_title"),
                                point: $(this).attr("data_point"),
                                message: $(this).attr("data_message")
                            }
                            gotoDoneRating(ratingData);
                            closePreventEventLayer();
                        });

                        appendCommentToBox(dataObj);
                        editRating();
                        closePreventEventLayer();
                    }
                });
            });
            
        }

        function gotoDoneRating(ratingData){
            let htmlRatingCommentDom =
            `<div id="rating_` + ratingData.item_id + `" class ="rating_model_container close_rating_comments">
                <div class="rating_modal_box">
                    <div class="rating_modal_body">
                        <div class="rating_results done_rating" id="rating_results_` +ratingData.item_id+ `">
                            <span class="rating_star_item" data_point="1"></span>
                            <span class="rating_star_item" data_point="2"></span>
                            <span class="rating_star_item" data_point="3"></span>
                            <span class="rating_star_item" data_point="4"></span>
                            <span class="rating_star_item" data_point="5"></span>
                        </div>`;
            if(ratingData.point){
                htmlRatingCommentDom += `
                <div class="rating_modal_greeting" id="rating_modal_greeting_` +ratingData.item_id+ `">
                    Cám ơn quý khách đã đánh giá cho sản phẩm `+ ratingData.item_title +`.
                </div>`;
            }
            htmlRatingCommentDom += `
                    <div class="rating_comment" id="rating_comment_` +ratingData.item_id+ `">
                            <textarea name="message" rows="4" readonly="readonly">`+ ratingData.message +`</textarea>
                        </div>
                    </div>
                    <div class="rating_modal_footer">
                        <button class="close_rating_comments">Đóng</button>
                    </div>
                </div>
            </div>`;
            $("body").append(htmlRatingCommentDom);

            let starResults = $("#rating_results_" +ratingData.item_id).children("span.rating_star_item");
            for(let index = 0; index < ratingData.point; index++){
                if(!starResults.eq(index).hasClass("full_point")){
                    starResults.eq(index).addClass("full_point");
                }
            }

            $(".rating_model_container").on("click", function(event){
                if($(event.target).hasClass("close_rating_comments")){
                    $("#rating_" + ratingData.item_id).remove();
                }
            });
            
        }

        function appendCommentToBox(dataObj){
            if($("#rating_general_info")){
                let generalRatingComment = `
                    <div class="rating_general_info_total">
                        <span>`+ (parseFloat(dataObj.averagePoint)).toFixed(1) +`</span>
                    </div>
                    <div class="rating_general_info_statistic" id="rating_general_info_statistic">`+
                        getChartDoms(dataObj.separateStarList)
                    + `</div>
                `;
                $("#rating_general_info").html(generalRatingComment);
                $("#rating_general_info_statistic").children(".point_item").each(function(){
                    $(this).find(".line_percentage").each(function(){
                        let width = $(this).attr("point_data")
                        $(this).width(width+"%");
                    });
                });
            }

            $("#rating_comments_count").html(dataObj.totalRating);
            let commentItems = ``;
            for (const [key, value] of Object.entries(dataObj.ratings)) {
                commentItems += `
                    <div class="rating_comment_item">
                        <div class="rating_comment_item_avatar">`+
                            getImageUser(value.user)
                        +`</div>
                        <div class="rating_comment_item_info">
                            <div class="rating_comment_item_name">`
                                + value.user.last_name +` `+ value.user.first_name +
                            `</div>
                            <div class="rating_row_group">
                                <div class="rating_comment_item_star_points" point_data=`+ value.point +`>
                                    <span class="rating_comment_item"></span>
                                    <span class="rating_comment_item"></span>
                                    <span class="rating_comment_item"></span>
                                    <span class="rating_comment_item"></span>
                                    <span class="rating_comment_item"></span>
                                </div>
                                <div class="rating_comment_item_time">
                                    `+ formatTime(value.created_at) +`
                                </div>
                            </div>`;
                if(value.message !== null && value.message !== ''){
                commentItems += `
                    <div
                        class="rating_comment_item_message"
                        id="rating_comment_item_message_`+ value.id +`"
                        data_message="`+ value.message +`">
                        `+ value.message +`
                    </div>`;
                }

                commentItems += `
                        </div>
                        `+ getEditDom(value) +`
                    </div>
                `;
            }

            $("#rating_comments_box_body").html(commentItems);
            $("#rating_comments_box_body").find(".rating_comment_item_star_points").each(function(){
                let dataPoint = $(this).attr("point_data");
                let starDoms = $(this).children(".rating_comment_item");
                for( let index = 0; index < dataPoint; index++){
                    $(this).children(".rating_comment_item").eq(index).addClass("full_point");
                }
            });
        };
        function getChartDoms(starList){
            let starListDom = ``;
            for (const [key, value] of Object.entries(starList)) {
                starListDom += `
                    <div class="point_item">
                        <div class="label">`+ key +`</div>
                        <div class="line">
                            <span class="line_percentage" point_data="`+ value.percentage +`"></span>
                        </div>
                        <div class="value">`+ value.percentage +`%</div>
                    </div>
                `;
            }
            return starListDom;
        }
        function getImageUser(user){
            let imgHTML = ``;
            if(user.social_img){
                imgHTML += `<img style="border-radius:50%" src="`+ user.social_img +`" />`;
            }
            else if(user.image){
                if(user.image.includes("googleusercontent")){
                    imgHTML += `<img style="border-radius:50%" src="`+ user.image +`" />`;
                }else{
                    imgHTML += `<img style="border-radius:50%" src="/upload/images/user/thumb/`+ user.image +`" />`;
                }   
            }
            else{
                let firstName = user.first_name;
                let lastName = user.last_name;
                imgHTML += `<span>`+ lastName.charAt(0) + firstName.charAt(0) +`</span>`;
            }
            return imgHTML;
        }

    </script>

    @if(Auth::user()->unlock('102'))
    <script>

        function getEditDom(rating){
            return `
                <div class="rating_comment_commands">
                    <a
                        href="javascript:void(0)"
                        class="rating_comment_item_message_edit"
                        dom_data="rating_comment_item_message_`+ rating.id +`"
                        data_id="`+ rating.id +`">sửa</a>
                </div>
            `;
        }
        function editRating(){
            $(".rating_comment_item_message_edit").on("click", function(event){
                let messageID = $(event.target).attr("dom_data");
                let rating_id =  $(event.target).attr("data_id");
                let type = "product";

                if(!$("#"+messageID).length){
                    $(this).closest(".rating_comment_item").children(".rating_comment_item_info").append(`
                        <div
                            class="rating_comment_item_message"
                            id="rating_comment_item_message_`+ rating_id +`"
                            data_message=""></div>
                    `);
                }

                let message = $("#"+messageID).attr("data_message");

                $("#"+messageID).html(`
                    <form class="rating_comment_item_form" id="rating_comment_item_form_`+ rating_id +`">
                        <textarea name="message" rows="4">`+ message +`</textarea>
                        <div class="rating_comment_item_form_commands">
                            <button type="button" id="rating_comment_item_form_submit_`+ rating_id +`">lưu</button>
                            <button type="button" id="rating_comment_item_form_cancel_`+ rating_id +`"">hủy</button>
                        </div>
                    </form>
                `);
                $("#rating_comment_item_form_cancel_"+ rating_id).on("click", function(event){
                    if(message !== ""){
                        $("#"+messageID).html(message);
                    }else{
                        $("#"+messageID).remove;
                    }
                });
                $("#rating_comment_item_form_submit_"+ rating_id).on("click", function(event){
                    preventEventLayer();

                    let ratingData = {
                        type: type,
                        rating_id: rating_id,
                        old_message: message
                    }
                    let _token = "{{csrf_token()}}";
                    let gate = "{{route('front.rating.updatebyadmin')}}";
                    let formData = new FormData($("#rating_comment_item_form_"+ rating_id)[0]);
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
                            
                            $("#"+messageID).html(dataObj.target_rating.message);
                            $("#"+messageID).attr("data_message", dataObj.target_rating.message);
                            closePreventEventLayer();
                        }
                    });
                });
            });
        }

    </script>
    @else
    <script>
        function getEditDom(rating){
            return ``;
        }
        function editRating(){
            return;
        }
    </script>
    @endif
@else
    <script>
        function getEditDom(rating){
            return ``;
        }
        function editRating(){
            return;
        }
    </script>
@endif

<script>
    document.addEventListener( 'DOMContentLoaded', function() {
        editRating();
        $("#rating_general_info_statistic").children(".point_item").each(function(){
            $(this).find(".line_percentage").each(function(){
                let width = $(this).attr("point_data")
                $(this).width(width+"%");
            });
        });
        $("#rating_comments_box_body").find(".rating_comment_item_star_points").each(function(){
            let dataPoint = $(this).attr("point_data");
            let starDoms = $(this).children(".rating_comment_item");
            for( let index = 0; index < dataPoint; index++){
                $(this).children(".rating_comment_item").eq(index).addClass("full_point");
            }
        });
    });
</script>
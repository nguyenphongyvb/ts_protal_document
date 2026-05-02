<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Chỉnh sửa thông tin</div>
    </div>
    <form class="auth_body" id="change_info_form" action="" method="post" enctype="multipart/form-data" >
        
        <div class="form_auth form_image">
            <div id="image_present_box" class="image_present_box">
                @if($user->image)
                    <img src="{{'/upload/images/user/thumb/'.$user->image}}" alt="user" id="image_present">
                    <a href="javascript:void(0)" class="image_present_delete " id="image_present_delete">Xóa</a>
                    <input type="checkbox" name="change_info_no_photo" id="change_info_no_photo" class="d-none" />
                @else
                    <img src="/assets/admin/images/no_photo.png" alt="no photo" id="image_present">
                    <a href="javascript:void(0)" class="image_present_delete hidden " id="image_present_delete">Xóa</a>
                @endif
            </div>
            <input type="file" name="change_info_image" id="change_info_image" accept="image/*" />
        </div>
        <div class="form_auth">
            <input type="hidden" class="form_control" id="change_info_id" name="change_info_id" value="{{$user->id}}" />
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="change_info_last_name" name="change_info_last_name" value="{{$user->last_name}}" placeholder=" họ (*)">
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="change_info_first_name" name="change_info_first_name" value="{{$user->first_name}}" placeholder=" tên (*)">
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="change_info_phone" name="change_info_phone" value="{{$user->phone}}" placeholder=" điện thoại">
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="change_info_occupation" name="change_info_occupation" value="{{$user->occupation}}" placeholder=" chuyên môn">
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="change_info_company" name="change_info_company" value="{{$user->company}}" placeholder=" công ty">
        </div>
        <div class="auth_captcha g-recaptcha" id="change_info_captcha">
        </div>
        <div class="form_auth_announce" id="form_change_info_auth_announce">
            @if(Session::has('form_change_info_announce'))
                <div class="form_announce">{!!Session::get('form_change_info_announce')!!}</div>
            @endif
            @if(Session::has('form_change_info_alert'))
                <div class="form_alert">{!!Session::get('form_change_info_alert')!!}</div>
            @endif
        </div>
        <div class="form_submit">
            <button type="button"
                title="đổi thông tin"
                id="form_submit_edit_info"
                class="form_submit_login">Đổi thông tin</button>
        </div>
    </form>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        $("#image_present").on("click",function(){
            $("#change_info_image").click();
        });
        $("#change_info_image").on("change",function(e){
            if( !$("#change_info_image").val()){
                $("#image_present_delete").click();
            }
            var image = document.getElementById('image_present');
            image.src = URL.createObjectURL(e.target.files[0]);
            $("#image_present_delete").removeClass("hidden");
            if($('#change_info_no_photo'))
                $('#change_info_no_photo').prop('checked', false);
        });
        $("#image_present_delete").on("click",function(){
            var image = document.getElementById('image_present');
            image.src = "/assets/admin/images/no_photo.png";
            $("#image_present_delete").addClass("hidden");
            $("#change_info_image").val(null);
            if($('#change_info_no_photo'))
                $('#change_info_no_photo').prop('checked', true);
        });


        $("#form_submit_edit_info").on("click", function(){
            preventEventLayer();
            $(".form_alert").remove();

            var _token = "{{csrf_token()}}";
            var gate = "{{route('auth.edit.info.submit')}}";
            var formData = new FormData($("#change_info_form")[0]);
            formData.append("_token",_token);

            $.ajax({
                url: gate,
                type: "post",
                dataType: "text",
                data:formData,
                processData: false,
                contentType: false,
                success: function(data){
                    var dataObj = JSON.parse(data);
                    if(dataObj.errors){
                        grecaptcha.reset(changeInfoCaptchaId);
                        $.each(dataObj.errors, function(key,value){
                            for(var i = 0 ; i< value.length ; i++){
                                $("#form_change_info_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                            }
                        });
                    }
                    else if(dataObj.fail){
                        grecaptcha.reset(changeInfoCaptchaId);
                        $("#form_change_info_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                    }
                    else if(dataObj.success){
                        $("#form_change_info_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                        location.reload();
                    }
                    closePreventEventLayer();
                }
            });
        });


        $(".show , .hide").on('click',function(){
            var inputID = $(this).attr('data_input_id');
            if($(this).hasClass("show")){
                $(this).removeClass("show");
                $(this).addClass("hide");
                $("#"+inputID).attr('type','text');
            }
            else{
                $(this).removeClass("hide");
                $(this).addClass("show");
                $("#"+inputID).attr('type','password');
            }

        });
    });
</script>

<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Đổi Mật Khẩu</div>
    </div>
    <form class="auth_body" id="change_pass_form" action="" method="post" enctype="multipart/form-data" >
        <div class="form_auth">
            <input type="hidden" class="form_control" id="change_pass_id" name="change_pass_id" value="{{$user->id}}" />
        </div>
        <div class="form_auth">
            <input type="password" class="form_control" id="change_pass_password_old" name="change_pass_password_old" placeholder="mật khẩu cũ (*)">
            <div class="show" data_input_id="change_pass_password_old"></div>

        </div>
        <div class="form_auth">
            <input type="password" class="form_control" id="change_pass_password" name="change_pass_password" placeholder="mật khẩu mới(*)">
            <div class="show" data_input_id="change_pass_password"></div>

        </div>
        <div class="form_auth">
            <input type="password" class="form_control" id="change_pass_password_confirmation" name="change_pass_password_confirmation" placeholder="xác nhận mật khẩu(*)">
            <div class="show" data_input_id="change_pass_password_confirmation"></div>
        </div>
        <div class="auth_captcha g-recaptcha" id="change_pass_captcha">
        </div>
        <div class="form_auth_announce" id="form_change_pass_auth_announce">
            @if(Session::has('form_change_pass_announce'))
                <div class="form_announce">{!!Session::get('form_change_pass_announce')!!}</div>
            @endif
            @if(Session::has('form_change_pass_alert'))
                <div class="form_alert">{!!Session::get('form_change_pass_alert')!!}</div>
            @endif
        </div>
        <div class="form_submit">
            <button type="button"
                title="đổi mật khẩu"
                id="form_submit_edit_pass"
                class="form_submit_login">Đổi mật khẩu</button>
        </div>
    </form>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){

        $("#form_submit_edit_pass").on("click", function(){

            preventEventLayer();
            $(".form_alert").remove();

            var _token = "{{csrf_token()}}";
            var gate = "{{route('auth.password.change.submit')}}";
            var formData = new FormData($("#change_pass_form")[0]);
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
                    console.log(dataObj);
                    if(dataObj.errors){
                        grecaptcha.reset(changePasswordCaptchaId);
                        $.each(dataObj.errors, function(key,value){
                            for(var i = 0 ; i< value.length ; i++){
                                $("#form_change_pass_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                            }
                        });
                    }
                    else if(dataObj.fail){
                        grecaptcha.reset(changePasswordCaptchaId);
                        $("#form_change_pass_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                    }
                    else if(dataObj.success){
                        $("#form_change_pass_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                        location.reload();
                    }
                    closePreventEventLayer();
                }
            });
        });


        //match mật khẩu
        $('#change_pass_password , #change_pass_password_confirmation').on('keyup',function(){
            var password = $("#change_pass_password").val();
            var password_confirmation = $("#change_pass_password_confirmation").val();
            if(!password && !password_confirmation){
                if($("#change_pass_password").hasClass("input_confirm_not_matched"))
                    $("#change_pass_password").removeClass("input_confirm_not_matched");
                if($("#change_pass_password_confirmation").hasClass("input_confirm_not_matched"))
                    $("#change_pass_password_confirmation").removeClass("input_confirm_not_matched");
                    if($("#change_pass_password").hasClass("input_confirm_matched"))
                    $("#change_pass_password").removeClass("input_confirm_matched");
                if($("#change_pass_password_confirmation").hasClass("input_confirm_matched"))
                    $("#change_pass_password_confirmation").removeClass("input_confirm_matched");
            }
            else if(password === password_confirmation){
                if($("#change_pass_password").hasClass("input_confirm_not_matched"))
                    $("#change_pass_password").removeClass("input_confirm_not_matched");
                if($("#change_pass_password_confirmation").hasClass("input_confirm_not_matched"))
                    $("#change_pass_password_confirmation").removeClass("input_confirm_not_matched");
                $("#change_pass_password").addClass("input_confirm_matched");
                $("#change_pass_password_confirmation").addClass("input_confirm_matched");
            }
            else{
                if($("#change_pass_password").hasClass("input_confirm_matched"))
                    $("#change_pass_password").removeClass("input_confirm_matched");
                if($("#change_pass_password_confirmation").hasClass("input_confirm_matched"))
                    $("#change_pass_password_confirmation").removeClass("input_confirm_matched");

                $("#change_pass_password").addClass("input_confirm_not_matched");
                $("#change_pass_password_confirmation").addClass("input_confirm_not_matched");
            }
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

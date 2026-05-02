<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Đăng Ký</div>
    </div>
    <form class="auth_body" id="register_form" action="" method="post" enctype="multipart/form-data" >
        <div class="form_auth">
            <input type="text" class="form_control" id="register_last_name" name="register_last_name" placeholder="nhập họ (*)">
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="register_first_name" name="register_first_name" placeholder="nhập tên (*)">
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="register_email" name="register_email" placeholder="nhập email (*)">
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="register_phone" name="register_phone" placeholder="nhập điện thoại">
        </div>

        <div class="form_auth">
            <input type="password" class="form_control" id="register_password" name="register_password" placeholder="nhập mật khẩu (*)">
            <div class="show" data_input_id="register_password"></div>

        </div>
        <div class="form_auth">
            <input type="password" class="form_control" id="register_password_confirmation" name="register_password_confirmation" placeholder="xác nhận mật khẩu (*)">
            <div class="show" data_input_id="register_password_confirmation"></div>
        </div>
        <div class="auth_captcha g-recaptcha" id="register_captcha">
        </div>
        <div class="form_auth_announce" id="form_register_auth_announce">
            @if(Session::has('form_register_announce'))
                <div class="form_announce">{!!Session::get('form_register_announce')!!}</div>
            @endif
            @if(Session::has('form_register_alert'))
                <div class="form_alert">{!!Session::get('form_register_alert')!!}</div>
            @endif
        </div>
        <div class="form_submit">
            <button type="button"
                title="gởi đăng ký"
                class="form_submit_login"
                id="form_submit_register">Đăng ký</button>
        </div>
    </form>
    <div class="auth_footer">
        trở về trang đăng nhập?
        <button type="button"
            class="button_link back_login"
            title="trở về khung đăng nhập"
        >đăng nhập</button>
    </div>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){

        $("#form_submit_register").on("click", function(){

            preventEventLayer();
            $(".form_alert").remove();

            var _token = "{{csrf_token()}}";
            var gate = "{{route('auth.register.submit')}}";
            var formData = new FormData($("#register_form")[0]);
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
                        if(dataObj.isActiveCaptcha){
                            if (typeof registerCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(registerCaptchaId);
                            }
                        }
                        $.each(dataObj.errors, function(key,value){
                            for(var i = 0 ; i< value.length ; i++){
                                $("#form_register_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                            }
                        });
                        closePreventEventLayer();
                    }
                    else if(dataObj.fail){
                        if(dataObj.isActiveCaptcha){
                            if (typeof registerCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(registerCaptchaId);
                            }
                        }
                        $("#form_register_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                        closePreventEventLayer();
                    }
                    else if(dataObj.success){
                        $("#form_register_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                        location.reload();
                    }
                }
            });
        });


        //match mật khẩu
        $('#register_password , #register_password_confirmation').on('keyup',function(){
            var password = $("#register_password").val();
            var password_confirmation = $("#register_password_confirmation").val();
            if(!password && !password_confirmation){
                if($("#register_password").hasClass("input_confirm_not_matched"))
                    $("#register_password").removeClass("input_confirm_not_matched");
                if($("#register_password_confirmation").hasClass("input_confirm_not_matched"))
                    $("#register_password_confirmation").removeClass("input_confirm_not_matched");
                    if($("#register_password").hasClass("input_confirm_matched"))
                    $("#register_password").removeClass("input_confirm_matched");
                if($("#register_password_confirmation").hasClass("input_confirm_matched"))
                    $("#register_password_confirmation").removeClass("input_confirm_matched");
            }
            else if(password === password_confirmation){
                if($("#register_password").hasClass("input_confirm_not_matched"))
                    $("#register_password").removeClass("input_confirm_not_matched");
                if($("#register_password_confirmation").hasClass("input_confirm_not_matched"))
                    $("#register_password_confirmation").removeClass("input_confirm_not_matched");
                $("#register_password").addClass("input_confirm_matched");
                $("#register_password_confirmation").addClass("input_confirm_matched");
            }
            else{
                if($("#register_password").hasClass("input_confirm_matched"))
                    $("#register_password").removeClass("input_confirm_matched");
                if($("#register_password_confirmation").hasClass("input_confirm_matched"))
                    $("#register_password_confirmation").removeClass("input_confirm_matched");

                $("#register_password").addClass("input_confirm_not_matched");
                $("#register_password_confirmation").addClass("input_confirm_not_matched");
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

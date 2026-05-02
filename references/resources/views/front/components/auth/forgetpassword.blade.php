<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Quên mật khẩu</div>

    </div>
    <form class="auth_body" id="forgotpassword_form" action="" method="post" enctype="multipart/form-data" >
        <div class="form_auth">
            <input type="text" class="form_control" id="forgot_email" name="forgot_email" placeholder="nhập email...">
        </div>
        <div class="auth_captcha g-recaptcha" id="forget_password_captcha">
        </div>
        <div class="form_auth_announce" id="form_forget_password_auth_announce">
        </div>
        <div class="form_submit">
            <button type="button"
                title="gởi yêu cầu"
                class="form_submit_login"
                id="form_forgot_password_submit">tạo mới mật khẩu</a>
        </div>
    </form>
    <div class="auth_footer">
        trở về trang đăng nhập?
        <button type="button"
            class="button_link back_login"
            title="trở về khung đăng nhập"
>đăng nhập</a>
    </div>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){

        $("#forgot_email").on('keypress',function(e){
            if (e.keyCode == 13) {
                $("#form_forgot_password_submit").click();
                return false;
            }
        });

        $("#form_forgot_password_submit").on("click", function(){

            preventEventLayer();
            $(".form_alert").remove();
            $(".form_announce").remove();

            var _token = "{{csrf_token()}}";
            var gate = "{{route('auth.forgotpassword.submit')}}";
            var formData = new FormData($("#forgotpassword_form")[0]);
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
                            if (typeof forgetPasswordCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(forgetPasswordCaptchaId);
                            }
                        }
                        $.each(dataObj.errors, function(key,value){
                            for(var i = 0 ; i< value.length ; i++){
                                $("#form_forget_password_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                            }
                        });
                    }
                    else if(dataObj.fail){
                        if(dataObj.isActiveCaptcha){
                            if (typeof forgetPasswordCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(forgetPasswordCaptchaId);
                            }
                        }
                        $("#form_forget_password_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                    }
                    else if(dataObj.success){
                        $("#form_forget_password_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                    }
                    closePreventEventLayer();
                }
            });
        });
    });
</script>

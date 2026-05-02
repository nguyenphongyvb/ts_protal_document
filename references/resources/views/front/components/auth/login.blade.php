<div class="auth_board" >
    <div class="auth_header">
        <div class="auth_header_logo">
        </div>
        <div class="auth_header_title">Đăng Nhập</div>
    </div>
    <form class="auth_body" id="login_form" action="" method="post" enctype="multipart/form-data" >
        <div class="form_submit">
            <a href="{{route('auth.login.social',['social'=>'facebook'])}}"
                class="form_submit_login login_facebook"
                id="login_facebook"
                data_type="facebook"
                title="đăng nhập Facebook"
            >Đăng nhập bằng Facebook</a>
            <a href="{{route('auth.login.social',['social'=>'google'])}}"
                class="form_submit_login login_google"
                id="login_google"
                data_type="google"
            >Đăng nhập bằng Google</a>
        </div>
        <div class="auth_break_line">
            <div class="auth_break_line_prefix"></div>
            <div class="auth_break_line_info">Hoặc</div>
            <div class="auth_break_line_subfix"></div>
        </div>
        <div class="form_auth">
            <input type="text" class="form_control" id="login_username" name="login_username" placeholder="nhập email">
        </div>
        <div class="form_auth">
            <input type="password" class="form_control" id="login_password" name="login_password" placeholder="nhập password">
        </div>
        <div class="form_auth_more">
            <label for="login_remember" class="login_remember">
                <input type="checkbox" name="login_remember" id="login_remember">
                Ghi nhớ đăng nhập
            </label>
            <button type="button"
                title="quên mật khẩu"
                class="login_forgot_password button_link"
                id="foget_pass"
                >Quên mật khẩu?</button>
        </div>
        <div class="auth_captcha g-recaptcha" id="login_captcha">
        </div>
        <div class="form_auth_announce" id="form_login_auth_announce">
            @if(Session::has('form_login_announce'))
                <div class="form_announce">{!!Session::get('form_login_announce')!!}</div>
            @endif
            @if(Session::has('form_login_alert'))
                <div class="form_alert">{!!Session::get('form_login_alert')!!}</div>
            @endif
        </div>
        <div class="form_submit">
            <button type="button"
                title="đăng nhập website"
                class="form_submit_login login_onsite"
                id="login_onsite"
                data_type="website">Đăng nhập</button>
        </div>
    </form>
    <div class="auth_footer">
        Bạn chưa có tài khoản?
        <button type="button"
            class="button_link"
            title="đăng ký tài khoản"
            id="resgister_popup">đăng ký</button>
    </div>
</div>
@if(Session::has('form_login_alert') || Session::has('form_login_announce'))
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        let LoginModel = new bootstrap.Modal(document.getElementById('loginFormPopup'), {
            keyboard: false,
        })
        LoginModel.show();
    });
</script>
@endif
<script>
    document.addEventListener( 'DOMContentLoaded', function(){

        $("#login_onsite").on("click", function(e){
            preventEventLayer();
            $(".form_alert").remove();

            var type = $(this).attr("data_type");
            var _token = "{{csrf_token()}}";
            var gate = "{{route('auth.login.submit')}}";
            var formData = new FormData($("#login_form")[0]);
            formData.append("_token",_token);
            formData.append("type",type);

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
                            if (typeof loginCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(loginCaptchaId);
                            }
                        }
                        $.each(dataObj.errors, function(key,value){
                            for(var i = 0 ; i< value.length ; i++){
                                $("#form_login_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                            }
                        });
                        closePreventEventLayer();
                    }
                    else if(dataObj.fail){
                        if(dataObj.isActiveCaptcha){
                            if (typeof loginCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(loginCaptchaId);
                            }
                        }
                        $("#form_login_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                        closePreventEventLayer();
                    }
                    else if(dataObj.success){
                        $("#form_login_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                        location.reload();
                    }
                }
            });
        });
    });
</script>

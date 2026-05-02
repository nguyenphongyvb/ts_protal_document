<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Đăng Nhập</div>
    </div>
    <form class="auth_body" id="login_form" action="" method="post" enctype="multipart/form-data" >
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
            <a href="{{route('auth.forgotpassword.index')}}"
                class="login_forgot_password"
                title="quên mật khẩu"
                rel="nofollow">Quên mật khẩu?</a>
        </div>
        <div class="auth_captcha">
            {!! NoCaptcha::display() !!}
        </div>
        <div class="form_auth_announce" id="form_auth_announce">
            @if(Session::has('form_login_announce'))
                <div class="form_announce">{!!Session::get('form_login_announce')!!}</div>
            @endif
            @if(Session::has('form_login_alert'))
                <div class="form_alert">{!!Session::get('form_login_alert')!!}</div>
            @endif
        </div>
        <div class="form_submit">
            <a href="javascript:void(0)"
                class="form_submit_login login_onsite"
                id="login_onsite"
                data_type="website"
                title="đăng nhập"
                rel="nofollow">Đăng nhập</a>
            <a href="{{route('auth.login.social',['social'=>'facebook'])}}"
                class="form_submit_login login_facebook"
                id="login_facebook"
                data_type="facebook"
                title="đăng nhập Facebook"
                rel="nofollow">Facebook</a>
            <a href="{{route('auth.login.social',['social'=>'google'])}}"
                class="form_submit_login login_google"
                id="login_google"
                data_type="google"
                title="đang nhập Google"
                rel="nofollow">Google</a>
        </div>
    </form>
    <div class="auth_footer">
        Bạn chưa có tài khoản?
        <a href="{{route('auth.register.index')}}"
            title="đăng ký tài khoản"
            rel="nofollow">đăng ký</a>
    </div>
</div>
<script>

    $("#login_onsite").on("click", function(){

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
                    grecaptcha.reset();
                    $.each(dataObj.errors, function(key,value){
                        for(var i = 0 ; i< value.length ; i++){
                            $("#form_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                        }
                    });
                }
                else if(dataObj.fail){
                    grecaptcha.reset();
                    $("#form_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                }
                else if(dataObj.success){
                    $("#form_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                    window.location.href = dataObj.success.redirect;
                }
                closePreventEventLayer();
            }
        });
    });
</script>

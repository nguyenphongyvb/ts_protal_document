<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Kích Hoạt Tài Khoản</div>
        <button type="button" class="btn-close command_box" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <form class="auth_body" id="register_form" action="" method="post" enctype="multipart/form-data" >
        <div class="form_auth_announce">
            <div class="form_warn">
                - Tài khoản chưa được kích hoạt.
            </div>
            <div class="form_warn">
                - Email : {{auth()->user()->email}}
            </div>
            <div class="form_warn">
                - Kiểm tra email để kích hoạt tài khoản.
            </div>
        </div>
        <div class="auth_captcha g-recaptcha" id="actived_account_captcha">
        </div>
        <div class="form_auth_announce" id="form_auth_actived_account_announce">
            @if(Session::has('form_announce'))
                <div class="form_announce">{!!Session::get('form_announce')!!}</div>
            @endif
            @if(Session::has('form_alert'))
                <div class="form_alert">{!!Session::get('form_alert')!!}</div>
            @endif
        </div>
        <div class="form_submit">
            <a href="javascript:void(0)" class="form_submit_register_resend" id="form_submit_register_resend" >Gởi lại email kích hoạt</a>

            <a href="{{route('auth.logout')}}">Thoát</a>

        </div>
    </form>
    <div class="auth_footer">
        trở về trang chủ?
        <a href="{{route('front.home')}}">trang chủ</a>
    </div>
</div>
<script>
    document.addEventListener( 'DOMContentLoaded', function(){
        $("#form_submit_register_resend").on("click", function(){
            preventEventLayer();
            $(".form_alert").remove();

            let _token = "{{csrf_token()}}";
            let gate = "{{route('auth.register.resendMail')}}";
            let formData = new FormData($("#register_form")[0]);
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
                        if(dataObj.isActiveCaptcha){
                            if (typeof activedAccountCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(activedAccountCaptchaId);
                            }
                        }
                        $.each(dataObj.errors, function(key,value){
                            grecaptcha.reset();
                            for(var i = 0 ; i< value.length ; i++){
                                $("#form_auth_actived_account_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                            }
                        });
                    }
                    else if(dataObj.fail){
                        if(dataObj.isActiveCaptcha){
                            if (typeof activedAccountCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(activedAccountCaptchaId);
                            }
                        }
                        $("#form_auth_actived_account_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                        if(dataObj.fail.redirect){
                            window.location.href = dataObj.fail.redirect;
                        }
                    }
                    else if(dataObj.success){
                        if(dataObj.isActiveCaptcha){
                            if (typeof activedAccountCaptchaId === 'undefined') {
                                loadRecaptchaScript();
                            }else{
                                grecaptcha.reset(activedAccountCaptchaId);
                            }
                        }
                        $("#form_auth_actived_account_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                    }
                    closePreventEventLayer();
                }
            });
        });

        //check state
        var checkState = setInterval(() => {
            var _token = "{{csrf_token()}}";
            var gate = "{{route('auth.register.checkactive')}}";
            $.ajax({
                url: gate,
                type: "post",
                dataType: "json",
                data:{
                    _token:_token,
                },
                success: function(dataObj) {

                    if(dataObj.state == 'actived'){
                        $('#register_form').html('<div class="form_auth_announce" id="form_auth_announce_actived"></div>');
                        $('#form_auth_announce_actived').html('<div class="form_warn"> - '+dataObj.messages+'.</div>');

                        clearInterval(checkState);
                    }
                    if(dataObj.redirect){
                        location.reload();
                    }
                },
            });
        }, 3000);
    });
</script>

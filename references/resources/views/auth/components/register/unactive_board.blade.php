<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Kích Hoạt Tài Khoản</div>
    </div>
    <form class="auth_body" id="register_form" action="" method="post" enctype="multipart/form-data" >
        <div class="form_auth_announce">
            <div class="form_warn">
                - Tài khoản chưa được kích hoạt.
            </div>
            <div class="form_warn">
                - Email : {{$email}}
            </div>
            <div class="form_warn">
                - Kiểm tra email để kích hoạt tài khoản.
            </div>
        </div>
        <div class="auth_captcha" id="auth_captcha">
            {!! NoCaptcha::display() !!}
        </div>
        <div class="form_auth_announce" id="form_auth_announce">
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
    
    $("#form_submit_register_resend").on("click", function(){

        preventEventLayer();
        $(".form_alert").remove();

        var _token = "{{csrf_token()}}";
        var gate = "{{route('auth.register.resendMail')}}";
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
                console.log(dataObj);
                if(dataObj.errors){
                    grecaptcha.reset();
                    $.each(dataObj.errors, function(key,value){
                        grecaptcha.reset();
                        for(var i = 0 ; i< value.length ; i++){
                            $("#form_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                        }
                    });
                }
                else if(dataObj.fail){
                    grecaptcha.reset();
                    $("#form_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                    if(dataObj.fail.redirect){
                        window.location.href = dataObj.fail.redirect;
                    }
                }
                else if(dataObj.success){
                    $("#form_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                }
                closePreventEventLayer();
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
                    window.location.href = dataObj.redirect;
                }
            },
        });
    }, 3000);
</script>
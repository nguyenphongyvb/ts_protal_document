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
        <div class="auth_captcha">
            {!! NoCaptcha::display() !!}
        </div>
        <div class="form_auth_announce" id="form_auth_announce">
            @if(Session::has('form_register_announce'))
                <div class="form_announce">{!!Session::get('form_register_announce')!!}</div>
            @endif
            @if(Session::has('form_register_alert'))
                <div class="form_alert">{!!Session::get('form_register_alert')!!}</div>
            @endif
        </div>
        <div class="form_submit">
            <a href="javascript:void(0)"
                class="form_submit_register"
                id="form_submit_register"
                title="gởi đăng ký tài khoản"
                rel="nofollow"
                >Đăng ký</a>
        </div>
    </form>
    <div class="auth_footer">
        trở về trang đăng nhập?
        <a href="{{route('auth.login.index')}}"
            title="trở về trang đăng nhập"
            ref="nofollow">đăng nhập</a>
    </div>
</div>
<script>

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
                }
                else if(dataObj.success){
                    $("#form_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                    if(dataObj.success.redirect){
                        window.location.href = dataObj.success.redirect;
                    } else {
                        location.reload();
                    }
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
</script>

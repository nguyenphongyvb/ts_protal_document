<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Đặt Lại Mật Khẩu</div>
    </div>
    <form class="auth_body" id="resetpassword_form" action="" method="post" enctype="multipart/form-data" >
        <div class="form_auth">
            <input type="password" class="form_control" id="reset_password" name="reset_password" placeholder="nhập mật khẩu...">
            <div class="show" data_input_id="reset_password"></div>
        </div>
        <div class="form_auth">
            <input type="password" class="form_control" id="reset_password_confirmation" name="reset_password_confirmation" placeholder="xác nhận mật khẩu...">
            <div class="show" data_input_id="reset_password_confirmation"></div>

        </div>

        <div class="form_auth_announce" id="form_auth_announce">

        </div>
        <div class="form_submit">
            <a href="javascript:void(0)" class="form_reset_password_submit" id="form_reset_password_submit">Cập nhật mật khẩu</a>
        </div>
    </form>
    <div class="auth_footer">
        trở về trang đăng nhập?
        <a href="{{route('auth.login.index')}}">đăng nhập</a>
    </div>
</div>
<script>
    $("#form_reset_password_submit").on("click", function(){

        preventEventLayer();
        $(".form_alert").remove();
        $(".form_announce").remove();

        var _token = "{{csrf_token()}}";
        var gate = "{{route('auth.resetpassword.submit')}}";
        var formData = new FormData($("#resetpassword_form")[0]);
        formData.append("_token",_token);
        formData.append("code","{{$code}}");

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
                    $.each(dataObj.errors, function(key,value){
                        for(var i = 0 ; i< value.length ; i++){
                            $("#form_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                        }
                    });
                }
                else if(dataObj.fail){
                    $("#form_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                    window.location.href = "{{route('auth.login.index')}}";
                }
                else if(dataObj.success){
                    $("#form_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                    setTimeout(() => {
                        // window.location.href = "{{route('auth.login.index')}}";
                        window.location.href = "{{route('front.home')}}";
                    }, 2000);
                }
                closePreventEventLayer();
            }
        });
    });

    //match mật khẩu
    $('#reset_password , #reset_password_confirmation').on('keyup',function(){
        var password = $("#reset_password").val();
        var password_confirmation = $("#reset_password_confirmation").val();
        if(!password && !password_confirmation){
            if($("#reset_password").hasClass("input_confirm_not_matched"))
                $("#reset_password").removeClass("input_confirm_not_matched");
            if($("#reset_password_confirmation").hasClass("input_confirm_not_matched"))
                $("#reset_password_confirmation").removeClass("input_confirm_not_matched");
                if($("#reset_password").hasClass("input_confirm_matched"))
                $("#reset_password").removeClass("input_confirm_matched");
            if($("#reset_password_confirmation").hasClass("input_confirm_matched"))
                $("#reset_password_confirmation").removeClass("input_confirm_matched");
        }
        else if(password === password_confirmation){
            if($("#reset_password").hasClass("input_confirm_not_matched"))
                $("#reset_password").removeClass("input_confirm_not_matched");
            if($("#reset_password_confirmation").hasClass("input_confirm_not_matched"))
                $("#reset_password_confirmation").removeClass("input_confirm_not_matched");
            $("#reset_password").addClass("input_confirm_matched");
            $("#reset_password_confirmation").addClass("input_confirm_matched");
        }
        else{
            if($("#reset_password").hasClass("input_confirm_matched"))
                $("#reset_password").removeClass("input_confirm_matched");
            if($("#reset_password_confirmation").hasClass("input_confirm_matched"))
                $("#reset_password_confirmation").removeClass("input_confirm_matched");

            $("#reset_password").addClass("input_confirm_not_matched");
            $("#reset_password_confirmation").addClass("input_confirm_not_matched");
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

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
        <div class="form_auth_announce" id="form_auth_announce">

        </div>
        <div class="form_submit">
            <a href="javascript:void(0)" class="form_forgot_password_submit" id="form_forgot_password_submit">tạo mới mật khẩu</a>
        </div>
    </form>
    <div class="auth_footer">
        trở về trang đăng nhập?
        <a href="{{route('auth.login.index')}}">đăng nhập</a>
    </div>
</div>
<script>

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
                    $.each(dataObj.errors, function(key,value){
                        for(var i = 0 ; i< value.length ; i++){
                            $("#form_auth_announce").append("<div class='form_alert'>- "+ value[i] +"</div>");
                        }
                    });
                }
                else if(dataObj.fail){
                    $("#form_auth_announce").append("<div class='form_alert'>- "+ dataObj.fail.messages +"</div>");
                }
                else if(dataObj.success){
                    $("#form_auth_announce").append("<div class='form_announce'>- "+ dataObj.success.messages +"</div>");
                }
                closePreventEventLayer();
            }
        });
    });
</script>

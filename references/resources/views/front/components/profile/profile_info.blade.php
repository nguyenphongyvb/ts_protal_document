<div class="profile_list_content">
    <div class="profile_list_content_header">
        <h2 class="profile_list_content_header_title actived">
            Thông tin cá nhân
        </h2>
    </div>

    <div class="profile_list_content_body" id="profile_list_content_body">
        <div class="profile_rows">
        @if($user->image)
            <img src="{{'/upload/images/user/thumb/'.$user->image}}" alt="user">
        @else
            <img src="/assets/admin/images/no_photo.png" alt="no photo">
        @endif
        </div>
        <div class="profile_rows">
            <span class="profile_row_label">Họ và tên:</span> <span class="profile_row_value">{{$user->last_name}} {{$user->first_name}}</span>
        </div>
        <div class="profile_rows">
            <span class="profile_row_label">Email:</span> <span class="profile_row_value">{{$user->email}}</span>
        </div>
        <div class="profile_rows">
            <span class="profile_row_label">Điện Thoại:</span> <span class="profile_row_value">{{$user->phone}}</span>
        </div>
        <div class="profile_rows">
            <span class="profile_row_label">Nghề Nghiệp:</span> <span class="profile_row_value">{{$user->occupation}}</span>
        </div>
        <div class="profile_rows">
            <span class="profile_row_label">Công ty:</span> <span class="profile_row_value">{{$user->company}}</span>
        </div>
    </div>
    <div>
        <button id="edit_user_info" data-bs-toggle="modal" data-bs-target="#editUserInfoFormPopup" class="form_submit_login">Sửa Thông Tin</button>
        @if($user->source == 'website')
        <button id="edit_user_password"data-bs-toggle="modal" data-bs-target="#editUserPassFormPopup" class="form_submit_login">Đổi Mật Khẩu</button>
        @endif
    </div>
</div>
<script type="text/javascript">
    
    var changeInfoCaptchaId;
    var changePasswordCaptchaId;

    var onloadEditUserCallback = function() {

        let changeInfoCaptcha = document.getElementById('change_info_captcha');
        if(changeInfoCaptcha){
            changeInfoCaptchaId = grecaptcha.render(changeInfoCaptcha, {
                'sitekey' : '6LdfhmgeAAAAAIMgg_DcXFsanlQ8aCw6ncu7vMc2',
            });
        }

        let changePasswordCaptcha = document.getElementById('change_pass_captcha');
        if(changePasswordCaptcha){
            changePasswordCaptchaId = grecaptcha.render(changePasswordCaptcha, {
                'sitekey' : '6LdfhmgeAAAAAIMgg_DcXFsanlQ8aCw6ncu7vMc2'
            });
        }
    }
</script>
{!! NoCaptcha::renderJs('vi', true, 'onloadEditUserCallback') !!}

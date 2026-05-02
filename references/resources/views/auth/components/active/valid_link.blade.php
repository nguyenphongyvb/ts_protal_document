<div class="auth_board">
    <div class="auth_header">
        <div class="auth_header_logo">

        </div>
        <div class="auth_header_title">Kích Hoạt Thành Công</div>
    </div>
    <div class="auth_body" id="resetpassword_form" >
        @if(isset($responseData['messages']))
            <div class="form_auth_announce" id="form_auth_announce">
                @foreach($responseData['messages'] as $message)
                    <div class="form_announce">- {{$message}}</div>
                @endforeach
            </div>
        @endif
    </div>
    <div class="auth_footer">
        trở về trang đăng nhập?
        <!-- <a href="{{route('auth.login.index')}}">đăng nhập</a> -->
        <a href="{{route('front.home')}}">đăng nhập</a>

    </div>
</div>

<script>
    function loadRecaptchaScript() {
        if (typeof grecaptcha === 'undefined') {
            var script = document.createElement('script');
            script.src = 'https://www.google.com/recaptcha/api.js?render=explicit&onload=onloadCallback&hl=vi';
            script.async = true;
            script.defer = true;
            document.head.appendChild(script);
        }
    }
    function onloadCallback() {
        let loginCaptcha = document.getElementById('login_captcha');
        if(loginCaptcha){
            var loginCaptchaId = grecaptcha.render(loginCaptcha, {
                'sitekey' : '6LdfhmgeAAAAAIMgg_DcXFsanlQ8aCw6ncu7vMc2',
            });
        }

        let registerCaptcha = document.getElementById('register_captcha');
        if(registerCaptcha){
            var registerCaptchaId = grecaptcha.render(registerCaptcha, {
                'sitekey' : '6LdfhmgeAAAAAIMgg_DcXFsanlQ8aCw6ncu7vMc2'
            });
        }

        let forgetPasswordCaptcha = document.getElementById('forget_password_captcha');
        if(forgetPasswordCaptcha){
            var forgetPasswordCaptchaId = grecaptcha.render(forgetPasswordCaptcha, {
                'sitekey' : '6LdfhmgeAAAAAIMgg_DcXFsanlQ8aCw6ncu7vMc2'
            });
        }

        let activedAccountCaptcha = document.getElementById('actived_account_captcha');
        if(activedAccountCaptcha){
            var activedAccountCaptchaId = grecaptcha.render(activedAccountCaptcha, {
                'sitekey' : '6LdfhmgeAAAAAIMgg_DcXFsanlQ8aCw6ncu7vMc2'
            });
        }
    }
</script>
@include('front.components.auth.auth_board')
@if($activedCaptcha)
<script>
    loadRecaptchaScript();
</script>
@endif
@if(isset($static['js_footer']))
@foreach($static['js_footer'] as $js)
    <script src="{{$js}}"></script>
@endforeach
@endif
<!-- Google tag (gtag.js) -->
{{-- <script async src="https://www.googletagmanager.com/gtag/js?id=AW-11022723734"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'AW-11022723734');
</script> --}}
    <!-- Google Tag Manager -->
    {{-- <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
        })(window,document,'script','dataLayer','GTM-WC7F78W');</script> --}}
    <!-- End Google Tag Manager -->

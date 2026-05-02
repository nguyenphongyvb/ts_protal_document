<!DOCTYPE html>
<html>
    @include('auth.components.layout.head')
    <body>
        <div class="content_box_auth" id="content_box">
            @yield('content')
        </div>
        @include('auth.components.layout.footer')

        
        @yield('script')
        
    </body>
</html>
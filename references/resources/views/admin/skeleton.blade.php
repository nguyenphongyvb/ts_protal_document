<!DOCTYPE html>
<html>
    @include('admin.components.layout.head')
    <body>
        @include('admin.components.layout.menu')
        @include('admin.components.layout.header')
        <div class="content_box" id="content_box">
            @yield('content')
        </div>
        @yield('script')
        @include('admin.components.layout.footer')
    </body>
</html>
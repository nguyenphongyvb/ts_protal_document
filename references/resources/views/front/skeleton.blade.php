<!DOCTYPE html>
<html lang="vi">
    @include('front.components.layout.head')
<body>
    <!-- Google Tag Manager (noscript) -->
<noscript><iframe src="ns "
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

    <main id="containner">
        @include('front.components.navigation.navigation')

        @include('front.components.layout.header')

        @yield('content')

        @include('front.components.layout.footer')

    </main>

    @include('front.components.layout.js_footer')
    @include('front.components.product.product_js_common')
    {{-- <script src="https://apis.google.com/js/platform.js?onload=renderBadge"
  async defer>
</script>

<script>
  window.renderBadge = function() {
    var ratingBadgeContainer = document.createElement("div");
      document.body.appendChild(ratingBadgeContainer);
      window.gapi.load('ratingbadge', function() {
        window.gapi.ratingbadge.render(
          ratingBadgeContainer, {
            "merchant_id": 654857030,
            "position": "BOTTOM_LEFT"
          });
     });
  }
</script> --}}
<script>
  setTimeout(() => {
    const script = document.createElement('script');
    script.src = "https://apis.google.com/js/platform.js?onload=renderBadge";
    script.async = true;
    script.defer = true;
    document.body.appendChild(script);
  }, 3000); // Delay 3 giây
</script>

<script>
  window.renderBadge = function() {
    const ratingBadgeContainer = document.createElement("div");
    document.body.appendChild(ratingBadgeContainer);

    window.gapi.load('ratingbadge', function() {
      window.gapi.ratingbadge.render(
        ratingBadgeContainer, {
          "merchant_id": 654857030,
          "position": "BOTTOM_LEFT"
        }
      );
    });
  };
</script>


</body>
</html>

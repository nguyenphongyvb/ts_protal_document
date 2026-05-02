<section class="footer">
    <div class="footer_container">
        @yield('footer_menu')
        <div class="footer_info">
            <ul class="footer_info_company">
                <li class="footer_info_company_item footer_info_company_address">Địa chỉ: {{ $contact->address }}</li>
                <li class="footer_info_company_item footer_info_company_phone">Kinh Doanh 1: {{ $contact->sale_phone }}
                </li>
                @if ($contact->sale_phone1 != null || $contact->sale_phone1 != '')
                    <li class="footer_info_company_item footer_info_company_phone">Kinh Doanh 2:
                        {{ $contact->sale_phone1 }}</li>
                @endif
                @if ($contact->sale_phone2 != null || $contact->sale_phone2 != '')
                    <li class="footer_info_company_item footer_info_company_phone">Kinh Doanh 3:
                        {{ $contact->sale_phone2 }}</li>
                @endif
                @if ($contact->sale_phone3 != null || $contact->sale_phone3 != '')
                    <li class="footer_info_company_item footer_info_company_phone">Kinh Doanh 4:
                        {{ $contact->sale_phone3 }}</li>
                @endif
                <li class="footer_info_company_item footer_info_company_phone">Chăm Sóc Khách Hàng:
                    {{ $contact->service_phone }}</li>
                <li class="footer_info_company_item footer_info_company_phone">Hỗ Trợ Kỹ Thuật:
                    {{ $contact->support_phone }}</li>
                <li class="footer_info_company_item footer_info_company_email">Email: {{ $contact->email }}</li>
                <li class="footer_info_company_item footer_info_company_website">Website:
                    {{ request()->getSchemeAndHttpHost() }}</li>

            </ul>
            <div class="footer_info_register">
                <a rel="nofollow" href="http://online.gov.vn/HomePage/CustomWebsiteDisplay.aspx?DocId=36397"
                    title="đã thông báo bộ công thương">
                    <img src="/assets/images/20150827110756-dathongbao.webp" alt="đã thông báo bộ công thương"
                        width="200px" style="aspect-ratio : 278 / 105;" loading="lazy">
                </a>
            </div>
        </div>

        <div class="footer_license">
            <div class="footer_license_company">
                TUYETSON.VN - KÊNH MUA SẮM TRỰC TUYẾN UY TÍN GIÁ TỐT HÀNG ĐẦU VIỆT NAM <br />
                Copyright © 2012 - 2017 Công ty TNHH Thương Mại Dịch Vụ Tin Học Tuyết Sơn <br />
                Giấy chứng nhận ĐKKD số: 0310976144 do Sở KH & ĐT TPHCM cấp lần đầu ngày 08/07/2011 <br />
                Địa chỉ: 361/60./145D Đường ĐT2, Tổ 11, Ấp 6, Xã Đông Thạnh, Huyện Hóc Môn, TP.HCM <br />
                Điện thoại: {{ $contact->sale_phone }} - Email: tuyetsoncomputer@gmail.com
            </div>
            <div class="footer_license_author">
                version 2.0 copyright by <a href="https://tuyetson.vn/" title="Tuyết Sơn">Tuyết Sơn </a>
            </div>
        </div>
    </div>
</section>
<div class="footer_fix">
    <div class="back_to_top" id="footer_fixed_back_top">
        <img class="back_to_top_icon" src="/assets/images/svg/arrow_up_white.svg" alt="về trang chủ" width="52px"
            height="52px" />
    </div>
    <a href="tel:{{ $contact->service_phone }}" class="telephone">
        <img class="fix_footer_icon" src="/assets/images/svg/phone.svg" alt="gọi điện" width="52px" height="52px" />
    </a>
    <a href="https://zalo.me/2408076087289231735" class="zalo_chat" target="_blank" rel="noopener noreferrer">
        <img class="fix_footer_icon" src="/assets/images/webp/zalo-messager-78.webp" alt="chat zalo" width="52px"
            height="52px" />
    </a>
    <a href="https://m.me/312894712054627" target="_blank" class="facebook_chat">
        <img class="fix_footer_icon" src="/assets/images/webp/facebook-messager-78.webp" alt="chatfacebook"
            width="52px" height="52px" />
    </a>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        $(window).scroll(function() {
            if ($(this).scrollTop()) {
                $('#footer_fixed_back_top').fadeIn('500');
            } else {
                $('#footer_fixed_back_top').fadeOut('500');
            }
        });
        $('#footer_fixed_back_top').click(function() {
            $('html, body').animate({
                scrollTop: 0
            }, 10)
        });
    });
</script>

<!-- Google tag (gtag.js) -->
{{-- <script async src="https://www.googletagmanager.com/gtag/js?id=G-5DLRXSDHR8"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){
        dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'G-5DLRXSDHR8');
</script> --}}

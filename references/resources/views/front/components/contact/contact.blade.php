<section class="contact">
    <div class="contact_container">
        <div class="contact_company">
            <div class="contact_company_logo">
                <img width="300px" style="aspect-ratio : 3 / 2;" src="/upload/images/contact/thumb/{{ $contact->logo }}"
                    alt="{{ $contact->name }}">
            </div>
            <div class="contact_company_info">
                <h2 class="contact_company_name">{{ $contact->name }}</h2>
                <p class="contact_company_tin">Mã số thuế: {{ $contact->tin }}</p>
                <p class="contact_company_address">Trụ sở chính: {{ $contact->address }}</p>

            </div>
            <div class="contact_company_phones">
                <p class="contact_title">Thông tin liên lạc</p>
                <p class="contact_company_phone"><span class="contact_company_phone_title">Phòng kinh doanh
                        1:</span><span>{{ $contact->sale_phone }}</span></p>

                @if ($contact->sale_phone1 != null && $contact->sale_phone1 != '')
                    <p class="contact_company_phone"><span class="contact_company_phone_title">Phòng kinh doanh
                            2:</span><span>{{ $contact->sale_phone1 }}</span></p>
                @endif
                @if ($contact->sale_phone2 != null && $contact->sale_phone2 != '')
                    <p class="contact_company_phone"><span class="contact_company_phone_title">Phòng kinh doanh
                            3:</span><span>{{ $contact->sale_phone2 }}</span></p>
                @endif
                @if ($contact->sale_phone3 != null && $contact->sale_phone3 != '')
                    <p class="contact_company_phone"><span class="contact_company_phone_title">Phòng kinh doanh
                            4:</span><span>{{ $contact->sale_phone3 }}</span></p>
                @endif
                <p class="contact_company_phone"><span class="contact_company_phone_title">Phòng CSKH
                        :</span><span>{{ $contact->service_phone }}</span></p>
                <p class="contact_company_phone"><span class="contact_company_phone_title">Phòng kỹ thuật
                        :</span><span>{{ $contact->support_phone }}</span></p>
            </div>
        </div>

        <div class="contact_company_details">
            <div>
                {!! $contact->content !!}
            </div>
        </div>
        <div class="contact_stores_info">
            <h2 class="contact_title">Danh Sách Cửa Hàng</h2>
            @if (isset($stores))
                @foreach ($stores as $store)
                    <div class="contact_store">
                        <h3 class="contact_store_name">{{ $store->name }}</h3>
                        <div class="contact_store_address">{{ $store->address }} </div>
                        <div>{!! $store->map !!}</div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</section>

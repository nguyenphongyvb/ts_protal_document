<header class="header">
    <div class="header_container">
        <div class="header_logo">
            <a href="{{route('front.home')}}">
                <img width="100px" style="aspect-ratio : 3 / 2;" src="/upload/images/contact/thumb/{{$contact->logo}}" alt="{{$contact->name}}">
            </a>
        </div>
        <div class="company_infomation">
            <div class="company_name">{{$contact->name}}</div>
            <div class="company_slogan">{{$contact->slogan}}</div>
            <div class="company_address"><span class="visible_sm">Đ/c : </span> <span class="visible_lg">Địa chỉ : </span>{{$contact->address}}</div>
            <div class="company_address"><span class="visible_sm"></span> <span class="visible_lg">Quy định giá tại website: </span>{{$contact->priceRegulations}}</div>

        </div>
    </div>
</header>



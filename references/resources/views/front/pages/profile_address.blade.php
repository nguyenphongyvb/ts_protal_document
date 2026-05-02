@extends('front.skeleton')
@section('content')
    @include('front.components.layout.breadcrumb')

    <div class="profiles_page_containner">

        @include('front.components.profile.profile_menu')
        @include('front.components.profile.profile_addresses')
    </div>

@endsection

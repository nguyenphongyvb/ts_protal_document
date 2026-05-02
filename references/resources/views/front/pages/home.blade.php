@extends('front.skeleton')
@section('content')
        @include('front.components.banner.banner')

        @include('front.components.category.category_boards')


@endsection
@section('footer_menu')
        @include('front.components.layout.footer_menu')
@endsection

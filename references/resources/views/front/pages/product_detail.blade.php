@extends('front.skeleton')
@section('content')
    @include('front.components.layout.breadcrumb')
    @include('front.components.product.product_detail')
    @include("front.components.product.product_related")

@endsection

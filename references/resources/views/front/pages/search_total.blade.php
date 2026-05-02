@extends('front.skeleton')
@section('content')
    @include('front.components.layout.breadcrumb')
    @if($searchField == 'san-pham')
        @include('front.components.product.product_pages')
    @elseif($searchField == 'tin-tuc')
        @include('front.components.article.article_search_pages')
    @endif
@endsection

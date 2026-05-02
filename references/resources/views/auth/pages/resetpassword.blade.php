@extends('auth.skeleton')
@section('content')
    @if($responseData['state'] =="success")
        @include('auth.components.reset.valid_link')
    @elseif($responseData['state'] =="fail")
        @include('auth.components.reset.invalid_link')
    @endif
@endsection    
@section('script')

@endsection
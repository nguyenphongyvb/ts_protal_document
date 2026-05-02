@extends('auth.skeleton')
@section('content')
    @if($responseData['state'] =="success")
        @include('auth.components.active.valid_link')
    @elseif($responseData['state'] =="fail")
        @include('auth.components.active.invalid_link')
    @endif
@endsection    
@section('script')

@endsection
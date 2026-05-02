<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,minimum-scale=1, initial-scale=1">
    @if(isset($meta['title']))
        <title>{{$meta['title']}}</title>
    @endif
    @if(isset($meta['description']))
        <meta name="description" content="{{$meta['description']}}">
    @endif
    @if(isset($meta['keywords']))
        <meta name="keywords" content="{{$meta['keywords']}}">
    @endif
    @if(isset($meta['author']))
        <meta name="author" content="{{$meta['author']}}">
    @endif
    @if(isset($meta['robots']))
        <meta name="robots" content="{{$meta['robots']}}" />
    @endif
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(isset($static['css']))
        @foreach($static['css'] as $css)
            <link href="{{$css}}" type="text/css" rel="stylesheet" />
        @endforeach 
    @endif
    @if(isset($static['js']))
        @foreach($static['js'] as $js)
            <script src="{{$js}}"></script>
        @endforeach 
    @endif
    <script src="https://cdn.tiny.cloud/1/aqi2736gu3p85194h8t29dlapphv35s7556ij7cqq7g5zca7/tinymce/5/tinymce.min.js" referrerpolicy="origin"></script>

</head>

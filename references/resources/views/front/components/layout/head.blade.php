<head>
    <meta charset="UTF-8" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta http-equiv="content-language" content="vi" />
    <meta name="viewport" content="width=device-width,minimum-scale=1, initial-scale=1.0" />
@if(isset($metaHead->meta_title))
    <title>{{$metaHead->meta_title}}</title>
@endif
@if(isset($metaHead->meta_description))
    <meta name="description" content="{{$metaHead->meta_description}}" />
@endif
@if(isset($metaHead->meta_keywords))
    <meta name="keywords" content="{{$metaHead->meta_keywords}}" />
@endif
@if(isset($metaHead->canonical))
    <link rel="canonical" href="{{$metaHead->canonical}}" />
@endif
    <meta name="robots" content="index, follow" />

    <meta property="og:locale" content="vi"/>
@if(isset($metaHead->url))
    <meta property="og:url" content="{{$metaHead->url}}" />
@endif
    <meta property="og:site_name" content="Tuyết Sơn" />
@if(isset($metaHead->meta_title))
    <meta property="og:title" content="{{$metaHead->meta_title}}" />
@endif
@if(isset($metaHead->meta_description))
    <meta property="og:description" content="{{$metaHead->meta_description}}" />
@endif
@if(isset($metaHead->image))
    <meta property="og:image" content="{{$metaHead->image}}" />
@endif
@if(isset($metaHead->meta_title))
    <meta name="twitter:title" content="{{$metaHead->meta_title}}" />
@endif
@if(isset($metaHead->image))
    <meta name="twitter:image" content="{{$metaHead->image}}" />
@endif


@if(isset($static['css']))
@foreach($static['css'] as $css)
    <link rel="preload" href="{{$css}}" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{$css}}"></noscript>
@endforeach
@endif
    <link href="/assets/front/app.css" type="text/css" rel="stylesheet" />
@if(isset($static['js']))
@foreach($static['js'] as $js)
    <script src="{{$js}}"></script>
@endforeach
@endif

@if(isset($dataStructs))
@foreach($dataStructs as $dataStruct)
    <script type="application/ld+json">
        {!!$dataStruct!!}
    </script>
@endforeach
@endif

</head>

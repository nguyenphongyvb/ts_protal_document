<section class="breadcrumb">
    @if(isset($breadcrumb))
        @foreach($breadcrumb as $breadcrumbKey => $path)
            @if(isset($path['path']))
            <a class="{!!($breadcrumbKey + 1 == count($breadcrumb))? 'breadcrumb_end' : 'breadcrumb_item'!!}" href="{{$path['path']}}">{{$path['title']}}</a>
            @else
            <p class="{!!($breadcrumbKey + 1 == count($breadcrumb))? 'breadcrumb_end' : 'breadcrumb_item'!!}">{{$path['title']}}</p>
            @endif
        @endforeach
    @endif
</section>

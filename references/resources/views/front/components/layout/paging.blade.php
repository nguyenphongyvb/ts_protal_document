@if($paging)
<div class="paging">
    <div class="paging_box">
    @if(isset($paging->minPage))
        <a class="paging_first_page" href="{{$paging->minPageLink}}"></a>
    @endif
    @if(isset($paging->previousPage))
        <a class="paging_previous_page" href="{{$paging->previousPageLink}}"></a>
    @endif

    @foreach($paging->showedPages->pages as $pageKey => $page)
        @if($page == $paging->activedPage)
        <a href="{{$paging->showedPages->pageLinks[$pageKey]}}" class="paging_actived_page" title="trang đầu">{{$page}}</a>
        @else
        <a href="{{$paging->showedPages->pageLinks[$pageKey]}}" title="trang trước">{{$page}}</a>
        @endif
    @endforeach

    @if(isset($paging->nextPage))
        <a class="paging_next_page" href="{{$paging->nextPageLink}}" title="trang sau"></a>
    @endif
    @if(isset($paging->maxPage))
        <a class="paging_last_page" href="{{$paging->maxPageLink}}" title="trang cuối"></a>
    @endif
    </div>
</div>
@endif

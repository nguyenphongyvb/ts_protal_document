<?php

namespace App\Http\Controllers\Front;

use App\Contracts\Repositories\OrderOrderRepoContract;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;

use App\Models\PostModel;
use App\Models\PostLv1Model;

use App\Models\MetaPageModel;
 

use App\Plugins\Paging;
use App\Plugins\DataStructGoogle;
use Illuminate\Support\Facades\View;

use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;

class FrontArticlePage extends FrontContentManeger
{
    private OrderOrderRepoContract $orderOrderRepo;

    function __construct(){
        $this->orderOrderRepo = new OrderOrderRepo();

        $this->numberItems = 7;
        $this->blockPages = 5;

        parent::__construct();

        $searchField = 'tin-tuc';
        $shareData = [
            'searchField' => $searchField
        ];
        view::share($shareData);
    }

    public function articleTotal(Request $request){

        $cart = $this->orderOrderRepo->getCart(Auth::id());

        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData)
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        else
            $metaHead = null;

        $breadcrumb = array(
            ['title' => 'Tin Tức']
        );

        $header = new \stdClass();
        $header->title = "Các Bài Viết";

        $menuColumn = new \stdClass;
        $menuColumn->title = "Danh mục tin tức";
        $menuColumn->route_label = 'front.article.lv1';
        $menuColumn->items = PostLv1Model::select('title','slug')
                                         ->where('status',1)
                                         ->orderBy('no','desc')
                                         ->get();

        $imagesDir['post']['original'] = '/upload/images/post/';
        $imagesDir['post']['standard'] = '/upload/images/post/standard/';
        $imagesDir['post']['thumb'] = '/upload/images/post/thumb/';

        $totalPages = PostModel::where("status",1)->count();
        $maxPage = ceil($totalPages / $this->numberItems);

        if(!isset($request->page))
            $activedPage = 1;
        elseif($request->page <= 1)
            return redirect()->route('front.article.total');
        elseif($request->page > $maxPage){
            return redirect()->route('front.article.total',['page' => $maxPage]);
        }
        else
            $activedPage = $request->page;

        $articles = new \stdClass();
        $articles->route = "front.article.detail";
        $articles->content = PostModel::getPageArticle($activedPage,$this->numberItems);

        $pages = new Paging(url()->current(), $totalPages, $this->numberItems, $activedPage, $this->blockPages);
        $paging = $pages->calPaging();

        $dataStructs[] = DataStructGoogle::articleBreadcrumb($articles->content);

        return view('front.pages.article_total',[
            'dataStructs' => $dataStructs,

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,

            'imagesDir' => $imagesDir,
            'breadcrumb' => $breadcrumb,
            "menuColumn" => $menuColumn,

            'header' => $header,
            'articles' => $articles,
            'paging' => $paging,
        ]);
    }

    public function articleLv1(Request $request, $slug){

        //getID
        $postLv1 = PostLv1Model::where('slug',$slug)
                                  ->where('status',1)
                                  ->first();
        if(!$postLv1){
            return redirect()->route('front.home');
        }

        $cart = $this->orderOrderRepo->getCart(Auth::id());
        $metaData = $postLv1;
        if($metaData)
            $metaHead = $this->setMetaArticle($metaData,'post','thumb');
        else
            $metaHead = null;

        $breadcrumb = array(
            ['title' => 'Tin Tức', 'path' => route('front.article.total')],
            ['title' => $postLv1->title],
        );

        $header = new \stdClass();
        $header->title = $postLv1->title;

        $menuColumn = new \stdClass;
        $menuColumn->title = "Danh mục tin tức";
        $menuColumn->route_label = 'front.article.lv1';
        $menuColumn->items = PostLv1Model::select('title','slug')
                                               ->where('status',1)
                                               ->orderBy('no','desc')
                                               ->get();
        $actived_url = $postLv1->slug;
        foreach($menuColumn->items as $index => $item){
            if($item->slug == $actived_url){
                $menuColumn->items[$index]->actived = true;
            }
            else{
                $menuColumn->items[$index]->actived = null;
            }
        }

        $imagesDir['post']['original'] = '/upload/images/post/';
        $imagesDir['post']['standard'] = '/upload/images/post/standard/';
        $imagesDir['post']['thumb'] = '/upload/images/post/thumb/';

        $totalPages = PostModel::where("status",1)->where('id_post_lv1', $postLv1->id)->count();
        $maxPage = ceil($totalPages / $this->numberItems);

        if(!isset($request->page))
            $activedPage = 1;
        elseif($request->page <= 1)
            return redirect()->route('front.article.lv1',['slug' => $slug]);
        elseif($request->page > $maxPage)
            return redirect()->route('front.article.lv1',['slug' => $slug, 'page' => $maxPage]);
        else
            $activedPage = $request->page;

        $articles = new \stdClass();
        $articles->route = "front.article.detail";
        $articles->content = PostModel::getPageArticle($activedPage, $this->numberItems, array('col' => 'id_post_lv1', 'value' => $postLv1->id));

        $pages = new Paging(url()->current(), $totalPages, $this->numberItems, $activedPage, $this->blockPages);
        $paging = $pages->calPaging();

        $dataStructs[] = DataStructGoogle::articleBreadcrumb($articles->content);

        return view('front.pages.article_lv1',[
            'dataStructs' => $dataStructs,

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,

            'imagesDir' => $imagesDir,
            'breadcrumb' => $breadcrumb,
            "menuColumn" => $menuColumn,

            'header' => $header,
            'articles' => $articles,
            'paging' => $paging,
        ]);
    }

    public function articleDetail(Request $request, $slug){

        $cart = $this->orderOrderRepo->getCart(Auth::id());

        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();

        $article = new \stdClass();
        $article->route = "front.article.detail";
        $article->content = PostModel::where('slug',$slug)
                            ->where('status',1)
                            ->first();
        if(!$article->content){
            return redirect()->route('front.home');
        }

        $metaData = $article->content;
        if($metaData)
            $metaHead = $this->setMetaArticle($metaData,'post','thumb');
        else
            $metaHead = null;

        $breadcrumb[] = ['title' => 'Tin Tức', 'path' => route('front.article.total')];

        if($article->content->articleLv1){
            $breadcrumb[] = [
                'title' => $article->content->articleLv1->title,
                'path' => route('front.article.lv1',['slug' => $article->content->articleLv1->slug])
            ];
        }

        $breadcrumb[] = ['title' => $article->content->title];

        $menuColumn = new \stdClass;
        $menuColumn->title = "Danh mục tin tức";
        $menuColumn->route_label = 'front.article.lv1';
        $menuColumn->items = PostLv1Model::select('title','slug')
                                         ->where('status',1)
                                         ->orderBy('no','desc')
                                         ->get();

        $actived_url = ($article->content->articleLv1) ? $article->content->articleLv1->slug : null;
        foreach($menuColumn->items as $index => $item){
            if($item->slug == $actived_url){
                $menuColumn->items[$index]->actived = true;
            }
            else{
                $menuColumn->items[$index]->actived = null;
            }
        }

        $imagesDir['post']['original'] = '/upload/images/post/';
        $imagesDir['post']['standard'] = '/upload/images/post/standard/';
        $imagesDir['post']['thumb'] = '/upload/images/post/thumb/';

        $relatedItems = new \stdClass();
        $relatedItems->code = "post";
        $relatedItems->title = "Bài Viết Tương Tự";
        $relatedItems->route = "front.article.detail";
        $relatedItems->items = PostModel::where('id_post_lv1',$article->content->id_post_lv1)
                                        ->where('status',1)
                                        ->get();
        
        $dataStructs[] = DataStructGoogle::article($article->content);

        return view('front.pages.article_detail',[
            'dataStructs' => $dataStructs,

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,

            'breadcrumb' => $breadcrumb,
            "menuColumn" => $menuColumn,
            'imagesDir' => $imagesDir,
            'article' => $article,
            'relatedItems' => $relatedItems,
        ]);
    }

}

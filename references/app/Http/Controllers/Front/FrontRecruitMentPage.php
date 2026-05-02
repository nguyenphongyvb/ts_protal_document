<?php

namespace App\Http\Controllers\Front;

use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;


// use Socialite;
use App\Models\RecruitmentModel;
 

use App\Plugins\Paging;

use App\Models\MetaPageModel;

use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;

class FrontRecruitMentPage extends FrontContentManeger
{
    private OrderOrderRepoContract $orderOrderRepo;

    function __construct(){
        $this->orderOrderRepo = new OrderOrderRepo();

        $this->numberItems = 20;
        $this->blockPages = 5;
        parent::__construct();

    }

    public function recruitTotal(Request $request){

        $cart = $this->orderOrderRepo->getCart(Auth::id());

        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData)
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        else
            $metaHead = null;

        $breadcrumb = array(
            ['title' => 'Tuyển Dụng']
        );

        $header = new \stdClass();
        $header->title = "Thông Tin Tuyển Dụng";

        $imagesDir['post']['original'] = '/upload/images/recruitment/';
        $imagesDir['post']['standard'] = '/upload/images/recruitment/standard/';
        $imagesDir['post']['thumb'] = '/upload/images/recruitment/thumb/';

        $totalPages = RecruitmentModel::where("status",1)->count();
        $maxPage = ceil($totalPages / $this->numberItems);

        if(!isset($request->page))
            $activedPage = 1;
        elseif($request->page <= 1)
            return redirect()->route('front.recruit.total');
        elseif($request->page > $maxPage){
            return redirect()->route('front.recruit.total',['page' => $maxPage]);
        }
        else
            $activedPage = $request->page;

        $articles = new \stdClass();
        $articles->route = "front.recruit.detail";
        $articles->content = RecruitmentModel::getPageArticle($activedPage,$this->numberItems);

        $pages = new Paging(url()->current(), $totalPages, $this->numberItems, $activedPage, $this->blockPages);
        $paging = $pages->calPaging();

        return view('front.pages.recruit_total',[

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,

            'imagesDir' => $imagesDir,
            'breadcrumb' => $breadcrumb,

            'header' => $header,
            'articles' => $articles,
            'paging' => $paging,

        ]);
    }


    public function recruitDetail(Request $request, $slug){

        $cart = $this->orderOrderRepo->getCart(Auth::id());

        $article = new \stdClass();
        $article->route = "front.recruit.detail";
        $article->content = RecruitmentModel::where('slug',$slug)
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

        $breadcrumb = array(
            ['title' => 'Tuyển Dụng', 'path' => route('front.recruit.total')],
            ['title' => $article->content->title]
        );

        $imagesDir['post']['original'] = '/upload/images/recruitment/';
        $imagesDir['post']['standard'] = '/upload/images/recruitment/standard/';
        $imagesDir['post']['thumb'] = '/upload/images/recruitment/thumb/';

        $relatedItems = new \stdClass();
        $relatedItems->code = "recruitment";
        $relatedItems->title = "Tin Tuyển Dụng Khác";
        $relatedItems->route = "front.recruit.detail";
        $relatedItems->items = RecruitmentModel::where('status', 1)
                                               ->get();

        return view('front.pages.recruit_detail',[

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,

            'breadcrumb' => $breadcrumb,
            'imagesDir' => $imagesDir,

            'article' => $article,
            'relatedItems' => $relatedItems,

        ]);
    }
}

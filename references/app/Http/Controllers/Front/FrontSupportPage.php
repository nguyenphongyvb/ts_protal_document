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

use App\Models\SupportModel;

use App\Models\MetaPageModel;


use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;

class FrontSupportPage extends FrontContentManeger
{
    private OrderOrderRepoContract $orderOrderRepo;

    function __construct(){
        $this->orderOrderRepo = new OrderOrderRepo();


        parent::__construct();
    }

    public function supportDetail(Request $request, $slug){

        $cart = $this->orderOrderRepo->getCart(Auth::id());

        $article = new \stdClass();
        $article->route = "front.support.detail";
        $article->content = SupportModel::where('slug',$slug)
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
            // ['title' => 'Tuyển Dụng', 'path' => route('front.ntroduction.total')],
            ['title' => $article->content->title]
        );

        $imagesDir['post']['original'] = '/upload/images/support/';
        $imagesDir['post']['standard'] = '/upload/images/support/standard/';
        $imagesDir['post']['thumb'] = '/upload/images/support/thumb/';

        $relatedItems = new \stdClass();
        $relatedItems->code = "support";
        $relatedItems->title = "Tin Khác";
        $relatedItems->route = "front.support.detail";
        $relatedItems->items = SupportModel::where('status', 1)
                                          ->get();

        return view('front.pages.support_detail',[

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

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

use App\Models\PolicyModel;

use App\Models\MetaPageModel;
 


use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;

class FrontPolicyPage extends FrontContentManeger
{
    private OrderOrderRepoContract $orderOrderRepo;

    function __construct(){
        $this->orderOrderRepo = new OrderOrderRepo();


        parent::__construct();



    }
    public function policyDetail(Request $request, $slug){

        $cart = $this->orderOrderRepo->getCart(Auth::id());

        $article = new \stdClass();
        $article->route = "front.policy.detail";
        $article->content = PolicyModel::where('slug',$slug)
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

        $imagesDir['post']['original'] = '/upload/images/policy/';
        $imagesDir['post']['standard'] = '/upload/images/policy/standard/';
        $imagesDir['post']['thumb'] = '/upload/images/policy/thumb/';

        $relatedItems = new \stdClass();
        $relatedItems->code = "policy";
        $relatedItems->title = "Tin Khác";
        $relatedItems->route = "front.policy.detail";
        $relatedItems->items = PolicyModel::where('status', 1)
                                          ->get();

        return view('front.pages.policy_detail',[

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

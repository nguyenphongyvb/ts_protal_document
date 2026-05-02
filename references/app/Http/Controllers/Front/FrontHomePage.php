<?php

namespace App\Http\Controllers\Front;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Contracts\Repositories\ProductLv1RepoContract;
use App\Repositories\ProductLv1Repo;

use App\Contracts\Product\ProductLv1ServiceContract;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Services\Product\ProductLv1Service;

use App\Models\BannerModel;


use App\Models\FavoriteModel;


use App\Models\MetaPageModel;
use App\Models\PostLv1Model;

use App\Models\IntroductionModel;
use App\Models\PolicyModel;
use App\Models\SupportModel;
use App\Models\RecruitmentModel;

use App\Plugins\DataStructGoogle;

use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;

class FrontHomePage extends FrontContentManeger
{
    private ProductLv1ServiceContract $productLv1Service;
    private ProductLv1RepoContract $productLv1Repo;
    private OrderOrderRepoContract $orderOrderRepo;


    function __construct()
    {
        $this->productLv1Service = new ProductLv1Service();
        $this->productLv1Repo = new ProductLv1Repo();
        $this->orderOrderRepo = new OrderOrderRepo();

        parent::__construct();
    }
    public function home(Request $request)
    {
        $cart = $this->orderOrderRepo->getCart(Auth::id());
        $favorites = FavoriteModel::getFavorites(Auth::id());

        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link', $urlPage)->first();
        if ($metaData) {
            $metaHead = $this->setMetaPage($metaData, 'meta_page', 'thumb');
        } else {
            $metaHead = null;
        }

        $imagesProductDir['productLv1']['original'] = '/upload/images/product_lv1/';
        $imagesProductDir['productLv1']['standard'] = '/upload/images/product_lv1/standard/';
        $imagesProductDir['productLv1']['thumb'] = '/upload/images/product_lv1/thumb/';

        $banners = BannerModel::getActivedBanners();
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }
        // dd($this->contact);
        $productsCategories = $this->productLv1Service->getRandomMasterProductsOfProductLv1s(6, $isWholesaler);
        $dataStructs[] = DataStructGoogle::searchBox();
        $dataStructs[] = DataStructGoogle::organization($this->contact);
        $dataStructs[] = DataStructGoogle::productLv1BreadCrumb($productsCategories);
        $dataStructs[] = DataStructGoogle::localBusiness($this->contact);
        return view('front.pages.home', [
            'dataStructs' => $dataStructs,

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,
            'favorites' => $favorites,

            'banners' => $banners,
            'productsCategories' => $productsCategories,

            'imagesProductDir' => $imagesProductDir

        ]);
    }

    public function sitemap()
    {
        $website = request()->getSchemeAndHttpHost();
        $pages = MetaPageModel::get();
        $productsMenu =  $this->productLv1Repo->getHierarchyProducts(4);
        $postsMenu =  PostLv1Model::getHierarchMenuInfo(2);

        $introductionsMenu =  IntroductionModel::getHierarchMenuInfo(1);
        $policiesMenu =  PolicyModel::getHierarchMenuInfo(1);
        $supportsMenu =  SupportModel::getHierarchMenuInfo(1);
        $recruitmentsMenu =  RecruitmentModel::getHierarchMenuInfo(1);

        return response()->view('front.sitemap', [
            'website' => $website,

            'pages' => $pages,
            'productsMenu' => $productsMenu,
            'postsMenu' => $postsMenu,

            'introductionsMenu' => $introductionsMenu,
            'policiesMenu' => $policiesMenu,
            'supportsMenu' => $supportsMenu,
            'recruitmentsMenu' => $recruitmentsMenu,

        ])->header('Content-Type', 'text/xml');
    }
}

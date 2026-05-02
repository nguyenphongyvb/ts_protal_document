<?php

namespace App\Http\Controllers\Front;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\MetaPageModel;
use App\Models\BannerModel;

use App\Contracts\Repositories\ProductRepoContract;
use App\Repositories\ProductRepo;

use App\Contracts\Repositories\ProductLv1RepoContract;
use App\Repositories\ProductLv1Repo;

use App\Contracts\Repositories\ProductLv2RepoContract;
use App\Repositories\ProductLv2Repo;

use App\Contracts\Repositories\ProductLv3RepoContract;
use App\Repositories\ProductLv3Repo;

use App\Contracts\Product\ProductDetailServiceContract;
use App\Services\Product\ProductDetailService;

use App\Contracts\Product\ProductLv2ServiceContract;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Services\Product\ProductLv2Service;

use App\Models\FavoriteModel;
use App\Models\RatingProductModel;
use App\Models\StoreModel;

use App\Plugins\Paging;
use App\Plugins\DataStructGoogle;

use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Models\PostModel;
use App\Models\PostRealtionToProductModel;
use App\Models\ProductModel;
use App\Models\TaxProductsModel;
use App\Repositories\OrderOrderRepo;

class FrontProductPage extends FrontContentManeger
{
    private int $numberItems;
    private int $blockPages;
    private ProductRepoContract $productRepo;
    private ProductLv1RepoContract $productLv1Repo;
    private ProductLv2RepoContract $productLv2Repo;
    private ProductLv3RepoContract $productLv3Repo;
    private ProductDetailServiceContract $productDetailService;
    private ProductLv2ServiceContract $productLv2Service;
    private OrderOrderRepoContract $orderOrderRepo;



    function __construct()
    {
        $this->productRepo = new ProductRepo();
        $this->productLv1Repo = new ProductLv1Repo();
        $this->productLv2Repo = new ProductLv2Repo();
        $this->productLv3Repo = new ProductLv3Repo();
        $this->productDetailService =  new ProductDetailService();
        $this->productLv2Service =  new ProductLv2Service();
        $this->orderOrderRepo = new OrderOrderRepo();

        $this->numberItems = 20;
        $this->blockPages = 5;
        parent::__construct();
    }

    public function productTotal(Request $request)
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

        $breadcrumb = array(
            ['title' => 'Sản Phẩm']
        );
        $banners = BannerModel::getActivedBanners();

        $imagesProductDir['productLv1']['original'] = '/upload/images/product_lv1/';
        $imagesProductDir['productLv1']['standard'] = '/upload/images/product_lv1/standard/';
        $imagesProductDir['productLv1']['thumb'] = '/upload/images/product_lv1/thumb/';

        $totalItems = $this->productRepo->getNumberActivedMasterProduct();
        $maxPage = ceil($totalItems / $this->numberItems);

        if (!isset($request->page)) {
            $activedPage = 1;
        } elseif ($request->page <= 1) {
            return redirect()->route('front.product.total');
        } elseif ($request->page > $maxPage) {
            return redirect()->route('front.product.total', ['page' => $maxPage]);
        } else {
            $activedPage = $request->page;
        }
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }
        $products = $this->productDetailService->getPageProduct($activedPage, $this->numberItems, [], $isWholesaler);
        $pages = new Paging(url()->current(), $totalItems, $this->numberItems, $activedPage, $this->blockPages);
        $paging = $pages->calPaging();

        $dataStructs[] = DataStructGoogle::productBreadcrumb($products);
        return view('front.pages.product_total', [
            'dataStructs' => $dataStructs,

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,
            'favorites' => $favorites,

            'breadcrumb' => $breadcrumb,
            'banners' => $banners,
            'title' => "sản phẩm",
            'imagesProductDir' => $imagesProductDir,
            'products' => $products,
            'paging' => $paging,
        ]);
    }

    public function productLv1(Request $request, $slug)
    {

        $productLv1 = $this->productLv1Repo->getActivedProductLv1($slug);
        if (!$productLv1) {
            return redirect()->route('front.home');
        }


        $cart = $this->orderOrderRepo->getCart(Auth::id());
        $favorites = FavoriteModel::getFavorites(Auth::id());


        $metaData = $productLv1;
        $metaHead = ($metaData) ? $this->setMetaProduct($metaData, 'product_lv1', 'thumb') : null;

        $breadcrumb = [
            ['title' => 'Sản Phẩm', 'path' => route('front.product.total')],
            ['title' => $productLv1->title],
        ];


        $totalItems = $this->productRepo->getNumberActivedMasterProduct(1, $productLv1->id_kiotviet);
        $maxPage = ceil($totalItems / $this->numberItems);

        if (!isset($request->page)) {
            $activedPage = 1;
        } elseif ($request->page <= 1) {
            return redirect()->route('front.product.lv1', ['slug' => $slug]);
        } elseif ($request->page > $maxPage) {
            return redirect()->route('front.product.lv1', ['slug' => $slug, 'page' => $maxPage]);
        } else {
            $activedPage = $request->page;
        }
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }

        $products = $this->productDetailService->getPageProduct(
            $activedPage,
            $this->numberItems,
            [
                'col' => 'id_kiotviet_lv1',
                'value' => $productLv1->id_kiotviet
            ],
            $isWholesaler
        );


        $pages = new Paging(url()->current(), $totalItems, $this->numberItems, $activedPage, $this->blockPages);
        $paging = $pages->calPaging();

        $dataStructs[] = DataStructGoogle::productBreadcrumb($products);

        return view('front.pages.product_lv1', [
            'dataStructs' => $dataStructs,

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,
            'favorites' => $favorites,

            'breadcrumb' => $breadcrumb,
            'title' => $productLv1->title,

            'products' => $products,
            'paging' => $paging,
        ]);
    }
    public function productLv2(Request $request, $slug)
    {
        $productLv2 = $this->productLv2Repo->getActivedProductLv2($slug);
        if (!$productLv2) {
            return redirect()->route('front.home');
        }

        $cart = $this->orderOrderRepo->getCart(Auth::id());
        $favorites = FavoriteModel::getFavorites(Auth::id());

        $metaData = $productLv2;
        $metaHead = ($metaData) ? $this->setMetaProduct($metaData, 'product_lv2', 'thumb') : null;

        $breadcrumb = [
            ['title' => 'Sản Phẩm', 'path' => route('front.product.total')],
            [
                'title' => $productLv2->productLv1->title,
                'path' => route('front.product.lv1', ['slug' => $productLv2->productLv1->slug])
            ],
            ['title' => $productLv2->title]
        ];

        $totalItems = $this->productRepo->getNumberActivedMasterProduct(2, $productLv2->id_kiotviet);
        $maxPage = ceil($totalItems / $this->numberItems);

        if (!isset($request->page)) {
            $activedPage = 1;
        } elseif ($request->page <= 1) {
            return redirect()->route('front.product.lv2', ['slug' => $slug]);
        } elseif ($request->page > $maxPage) {
            return redirect()->route('front.product.lv2', ['slug' => $slug, 'page' => $maxPage]);
        } else {
            $activedPage = $request->page;
        }
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }
        $products = $this->productDetailService->getPageProduct(
            $activedPage,
            $this->numberItems,
            [
                'col' => 'id_kiotviet_lv2',
                'value' => $productLv2->id_kiotviet
            ],
            $isWholesaler
        );

        $pages = new Paging(url()->current(), $totalItems, $this->numberItems, $activedPage, $this->blockPages);
        $paging = $pages->calPaging();

        $dataStructs[] = DataStructGoogle::productBreadcrumb($products);

        return view('front.pages.product_lv2', [
            'dataStructs' => $dataStructs,

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,
            'favorites' => $favorites,

            'breadcrumb' => $breadcrumb,
            'title' => $productLv2->title,

            'products' => $products,
            'paging' => $paging
        ]);
    }
    public function productLv3(Request $request, $slug)
    {
        $productLv3 = $this->productLv3Repo->getActivedProductLv3($slug);
        if (!$productLv3) {
            return redirect()->route('front.home');
        }

        $cart = $this->orderOrderRepo->getCart(Auth::id());
        $favorites = FavoriteModel::getFavorites(Auth::id());

        $metaData = $productLv3;
        $metaHead = ($metaData) ? $this->setMetaProduct($metaData, 'product_lv3', 'thumb') : null;

        $breadcrumb = [
            ['title' => 'Sản Phẩm', 'path' => route('front.product.total')],
            [
                'title' => $productLv3->productLv2->productLv1->title,
                'path' => route('front.product.lv1', ['slug' => $productLv3->productLv2->productLv1->slug])
            ],
            [
                'title' => $productLv3->productLv2->title,
                'path' => route('front.product.lv2', ['slug' => $productLv3->productLv2->slug])
            ],
            ['title' => $productLv3->title]
        ];

        $totalItems = $this->productRepo->getNumberActivedMasterProduct(3, $productLv3->id_kiotviet);
        $maxPage = ceil($totalItems / $this->numberItems);

        if (!isset($request->page)) {
            $activedPage = 1;
        } elseif ($request->page <= 1) {
            return redirect()->route('front.product.lv3', ['slug' => $slug]);
        } elseif ($request->page > $maxPage) {
            return redirect()->route('front.product.lv3', ['slug' => $slug, 'page' => $maxPage]);
        } else {
            $activedPage = $request->page;
        }
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }
        $products = $this->productDetailService->getPageProduct(
            $activedPage,
            $this->numberItems,
            [
                'col' => 'id_kiotviet_lv3',
                'value' => $productLv3->id_kiotviet
            ],
            $isWholesaler
        );

        $pages = new Paging(url()->current(), $totalItems, $this->numberItems, $activedPage, $this->blockPages);
        $paging = $pages->calPaging();

        $dataStructs[] = DataStructGoogle::productBreadcrumb($products);

        return view('front.pages.product_lv3', [
            'dataStructs' => $dataStructs,

            'metaHead' => $metaHead,
            'static' => $this->static,

            'cart' => $cart,
            'favorites' => $favorites,

            'breadcrumb' => $breadcrumb,

            'products' => $products,
            'title' => $productLv3->title,
            'paging' => $paging
        ]);
    }

    public function productDetail(Request $request, $slug)
    {
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }
        $product = $this->productDetailService->getBunchOfAnyProduct($slug, $isWholesaler);
        if (!$product) {
            return redirect()->route('front.home');
        }
        $taxProductValue = TaxProductsModel::where("tax_code", $product->tax_product_code)->first();
        $warrantyValue = $this->extractWarrantyValues($product->warranty);
        if (Auth::check()) {
            $product->doneRating =
                RatingProductModel::where("user_id", Auth::id())->where("product_id", $product->id)->first();
        }
        $cart = $this->orderOrderRepo->getCart(Auth::id());
        $favorites = FavoriteModel::getFavorites(Auth::id());

        $metaData = $product;
        $metaHead = ($metaData) ? $this->setMetaProduct($metaData, 'product', 'thumb') : null;
        $dataStructs[] = DataStructGoogle::product($product);

        $breadcrumb = [
            ['title' => 'Sản Phẩm', 'path' => route('front.product.total')],
            [
                'title' => $product->productLv1->title,
                'path' => route('front.product.lv1', ['slug' => $product->productLv1->slug])
            ],
            [
                'title' => $product->productLv2->title,
                'path' => route('front.product.lv2', ['slug' => $product->productLv2->slug])
            ],
            [
                'title' => $product->productLv3->title,
                'path' => route('front.product.lv3', ['slug' => $product->productLv3->slug])
            ],
            ['title' => $product->title]
        ];
        $relatedProducts = $this->productLv2Service
            ->getRandomMasterProducts($product->productLv2->id, 20, $isWholesaler);
        $bunchOfProductsData = $this->productDetailService->getBunchOfProductData($product);
        $stores = StoreModel::where('status', 1)->get();
        $relationPosts = $this->getRelationPost($slug);
        return view('front.pages.product_detail', [
            'metaHead' => $metaHead,
            'dataStructs' => $dataStructs,
            'static' => $this->static,

            'cart' => $cart,
            'favorites' => $favorites,

            'breadcrumb' => $breadcrumb,

            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'bunchOfProductsData' => $bunchOfProductsData,
            'stores' => $stores,
            'taxProductValue' => $taxProductValue,
            'warrantyValue' => $warrantyValue,
            'relationPosts' => $relationPosts
        ]);
    }
    function getRelationPost($slug)
    {
        $productId = ProductModel::where('slug', $slug)->first()->id;
        $postRelationIds = PostRealtionToProductModel::where('id_product', $productId)->get();
        $PostRelationArray = [];
        foreach ($postRelationIds as $postRelationId) {
            $Post = PostModel::where('id', $postRelationId->id_post)->first();
            $postObj = new \stdClass;
            $postObj->title = $Post->title;
            $link = env('CANONICAL_URL') . '/tin-tuc/' . $Post->slug;
            $postObj->link = $link;
            $PostRelationArray[] = $postObj;
        }
        return $PostRelationArray;
    }

    private function extractWarrantyValues($str)
    {
        if ($str === null || $str === "null") {
            return "Liên Hệ";
        }
        if ($str === "NOWA") {
            return "Không Bảo Hành";
        }
        $dIndex = strpos($str, 'D');
        $mIndex = strpos($str, 'M');
        $yIndex = strpos($str, 'Y');
        $eIndex = strpos($str, 'E');

        $day = substr($str, $dIndex + 1, $mIndex - $dIndex - 1);
        $month = substr($str, $mIndex + 1, $yIndex - $mIndex - 1);
        $year = substr($str, $yIndex + 1, $eIndex - $yIndex - 1);
        $daytext = "";
        $monthtext = "";
        $yeartext = "";
        if ($day) {
            $daytext = " ngày ";
        }
        if ($month) {
            $monthtext = " tháng ";
        }
        if ($year) {
            $yeartext = " năm ";
        }
        return $year . $yeartext . $month . $monthtext . $day . $daytext;
    }
}

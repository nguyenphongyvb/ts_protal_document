<?php

namespace App\Http\Controllers\Front;

use App\Contracts\Product\ProductDetailServiceContract;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;


use App\Models\MetaPageModel;
use App\Models\BannerModel;


use App\Models\ProductLv1Model;
use App\Models\ProductModel;



use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Models\OrderCartModel;
use App\Models\RatingProductModel;
use App\Repositories\OrderOrderRepo;
use App\Services\Product\ProductDetailService;

class FeatureOrder extends FrontContentManeger
{
    private OrderOrderRepoContract $orderOrderRepo;
    private ProductDetailServiceContract $productDetailService;

    function __construct()
    {
        $this->orderOrderRepo = new OrderOrderRepo();
        parent::__construct();
        $this->productDetailService =  new ProductDetailService();
    }
    public function index(Request $request)
    {
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }
        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());
        foreach ($cart->details as $key => $ca) {
            $slug = $ca->info->slug;
            $product = $this->productDetailService->getBunchOfProduct($slug, $isWholesaler);
            $checkRate = new RatingProductModel();
            if(!$product){
                $productId = ProductModel::where('slug',$slug)->first()->id;
                $checkRate = RatingProductModel::where('user_id', Auth::id())->where('product_id', $productId)->first();
            }else{
                $checkRate = RatingProductModel::where('user_id', Auth::id())->where('product_id', $product->id)->first();
            }

            if ($checkRate) {
                $cart->details[$key]->info->rate = true;
            } else {
                $cart->details[$key]->info->rate = false;
            }
        }
        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link', $urlPage)->first();
        if ($metaData)
            $metaHead = $this->setMetaPage($metaData, 'meta_page', 'thumb');
        else
            $metaHead = null;

        $imagesProductDir['product']['original'] = '/upload/images/product/';
        $imagesProductDir['product']['standard'] = '/upload/images/product/standard/';
        $imagesProductDir['product']['thumb'] = '/upload/images/product/thumb/';

        $imagesProductDir['productLv1']['original'] = '/upload/images/product_lv1/';
        $imagesProductDir['productLv1']['standard'] = '/upload/images/product_lv1/standard/';
        $imagesProductDir['productLv1']['thumb'] = '/upload/images/product_lv1/thumb/';

        $breadcrumb = array(
            ['title' => 'Giỏ hàng']
        );
        return view('front.pages.cart', [
            'metaHead' => $metaHead,
            'static' => $this->static,
            'breadcrumb' => $breadcrumb,
            'cart' => $cart,
            'imagesProductDir' => $imagesProductDir,

        ]);
    }

    public function addItem(Request $request)
    {
        $userId = Auth::id();

        $productId = $request->id;
        if ($request->qty > 0)
            $qty = $request->qty;
        else
            $qty = 1;

        $responseData['addItem']['info'] = ProductModel::select('*')
            ->where('id', $productId)
            ->first();
        if (!$responseData['addItem']['info']) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không đúng id";
            return response()->json($responseData);
        }

        $cartItem = OrderCartModel::where('id_user', $userId)
            ->where('id_product', $productId)
            ->first();

        if (!$cartItem) {
            $cartItem = new OrderCartModel();
            $cartItem->id_user = $userId;
            $cartItem->id_product = $productId;
            $cartItem->qty = $qty;
            $cartItem->item_discount = 0.0;
        } else {
            $cartItem->qty = $cartItem->qty + $qty;
        }
        $cartItem->save();

        $cartItems = OrderCartModel::select(DB::raw('SUM(qty) as total_qty'))
            ->where('id_user', $userId)
            ->first();

        $responseData['state'] = "success";
        $responseData['totalItems'] = $cartItems->total_qty;
        $responseData['addItem']['number'] = $qty;

        return response()->json($responseData);
    }


    public function modifyItem(Request $request)
    {
        $userId = Auth::id();

        $productId = $request->id;
        if ($request->qty > 0)
            $qty = $request->qty;
        else
            $qty = 1;

        $item = ProductModel::select('*')
            ->where('id', $productId)
            ->first();
        if (!$item) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không đúng id";
            return response()->json($responseData);
        }

        $cartItem = OrderCartModel::where('id_user', $userId)
            ->where('id_product', $productId)
            ->first();

        if (!$cartItem) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không có trong giỏ";
            return response()->json($responseData);
        } else {
            $cartItem->qty = $qty;
        }
        $cartItem->save();

        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());

        foreach ($cart->details as $product) {
            if ($product->info->id == $productId) {
                $responseData['modifyItem'] = $product;
            }
        }
        $responseData['state'] = "success";
        $responseData['cart'] = $cart;

        return response()->json($responseData);
    }

    public function deleteItem(Request $request)
    {
        $userId = Auth::id();

        $productId = $request->id;

        $item = ProductModel::select('*')
            ->where('id', $productId)
            ->first();
        if (!$item) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không đúng id";
            return response()->json($responseData);
        }

        $cartItem = OrderCartModel::where('id_user', $userId)
            ->where('id_product', $productId)
            ->first();

        if (!$cartItem) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không có trong giỏ";
            return response()->json($responseData);
        }

        $cartItem->delete();

        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());

        $responseData['removedItem']['id'] = $productId;
        $responseData['state'] = "success";
        $responseData['cart'] = $cart;

        return response()->json($responseData);
    }

    public function resetCart(Request $request)
    {
        $userId = Auth::id();

        $cartItem = OrderCartModel::where('id_user', $userId)
            ->delete();
        $responseData['state'] = "success";

        return response()->json($responseData);
    }
}

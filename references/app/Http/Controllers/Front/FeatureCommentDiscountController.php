<?php

namespace App\Http\Controllers\Front;

use App\Contracts\Discount\CommentDiscountServiceContract;
use App\Contracts\Product\ProductDetailServiceContract;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Contracts\Repositories\ProductRepoContract;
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
use App\Repositories\ProductRepo;
use App\Services\Discount\CartCommentDiscountService;
use App\Services\Product\ProductDetailService;
use Illuminate\Support\Facades\Log;
use stdClass;

class FeatureCommentDiscountController extends FrontContentManeger
{
    private CommentDiscountServiceContract $commentdiscountservice;
    private ProductRepoContract $productRepo;
    private OrderOrderRepoContract $orderOrderRepo;
    private ProductDetailService $productDetailService;

    function __construct()
    {
        $this->productDetailService = new ProductDetailService();
        $this->productRepo = new ProductRepo();
        $this->orderOrderRepo = new OrderOrderRepo();
        parent::__construct();
        $this->commentdiscountservice =  new CartCommentDiscountService();
    }
    public function addRating(Request $request){
        if(!Auth::check()){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="authentication is not valid";
            return response()->json($responseData);
        }
        $tagetedPrice=0;
        $checkUserVsProductid = OrderCartModel::where('id_user',Auth::id())->where('id_product',$request->item_id)->first();
        if($checkUserVsProductid){
            $tagetedPrice = ProductModel::getFullDetailsProductById($request->item_id)->targetedPrice;
        }
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }

        $userID = Auth::id();
        $newRating = new RatingProductModel;
        $newRating->product_id = $request->item_id;
        $newRating->user_id = $userID;
        $newRating->point = $request->point;
        $newRating->message = htmlspecialchars($request->message);
        $newRating->save();

        $getPriceDiscount = $this->commentdiscountservice->calDiscountItem($tagetedPrice);
        $cart = OrderCartModel::where('id_user',Auth::id())->where('id_product',$request->item_id)->first();
        $cart->item_discount = $getPriceDiscount;
        $cart->save();
        $isWholesaler = false;
        if(Auth::check() && Auth::user()->unlock(103)){
            $isWholesaler = true;
        }
        $cart = $this->orderOrderRepo->getFullInfoCart($userID);
        $responseData = $this->productRepo->getActivedMasterProduct($request->item_id, 'id', $isWholesaler);
        $responseData['item_discount'] = $getPriceDiscount;
        $responseData['cart'] = $cart;
        return response()->json($responseData);
    }
}

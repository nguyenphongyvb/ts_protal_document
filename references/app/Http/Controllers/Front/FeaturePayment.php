<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;


use App\Api\GiaoHang\GiaoHangTietKiem;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Models\MetaPageModel;
use App\Models\BannerModel;


use App\Models\ProductLv1Model;
use App\Models\ProductModel;
use App\Models\ProfileAddressModel;


use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;

class FeaturePayment extends FrontContentManeger
{
    private OrderOrderRepoContract $orderOrderRepo;

    function __construct(){
        $this->orderOrderRepo = new OrderOrderRepo();

        parent::__construct();

    }
    public function index(Request $request){

        $addressDefault = ProfileAddressModel::getDefaultAddress(Auth::id());
        if(!$addressDefault){
            return redirect()->route('front.address.index');
        }

        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());
        $giaoHangTietKiem = new GiaoHangTietKiem();
        $deliveryInfo = $giaoHangTietKiem->getReferencedPrice($cart,$addressDefault);

        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData)
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        else
            $metaHead = null;

        $imagesProductDir['product']['original'] = '/upload/images/product/';
        $imagesProductDir['product']['standard'] = '/upload/images/product/standard/';
        $imagesProductDir['product']['thumb'] = '/upload/images/product/thumb/';

        $imagesProductDir['productLv1']['original'] = '/upload/images/product_lv1/';
        $imagesProductDir['productLv1']['standard'] = '/upload/images/product_lv1/standard/';
        $imagesProductDir['productLv1']['thumb'] = '/upload/images/product_lv1/thumb/';

        $breadcrumb = array(
            ['title' => 'Thanh toán']
        );

        return view('front.pages.payment',[
            'metaHead' => $metaHead,
            'static' => $this->static,
            'breadcrumb' => $breadcrumb,

            'cart' => $cart,
            'addressDefault' => $addressDefault,
            'deliveryInfo' => $deliveryInfo,

            'imagesProductDir'=> $imagesProductDir

        ]);
    }

    public function createTransaction(Request $request){
        return response()->json($request->all());
    }
}

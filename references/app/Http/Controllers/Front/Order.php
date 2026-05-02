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


use App\Models\ProductModel;

use App\Models\ProductLv1Model;
use App\Models\ProductLv2Model;
use App\Models\ProductLv3Model;

use App\Models\CartModel;



use App\Http\Controllers\Front\General\FrontContentManeger;
class Order extends FrontContentManeger
{
    function __construct(){

    }

    public function addItem(Request $request){
        $userId = Auth::id();

        $productId = $request->id;
        $qty = $request->qty;

        $responseData['addItem']['info'] = ProductModel::select('*')
                                                       ->where('id',$productId)
                                                       ->first();
        if(!$responseData['addItem']['info']){
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không đúng id";
            return response()->json($responseData);
        }

        $cartItem = CartModel::where('id_user',$userId)
                              ->where('id_product',$productId)
                              ->first();

        if(!$cartItem){
            $cartItem = new CartModel;
            $cartItem->id_user = $userId;
            $cartItem->id_product = $productId;
            $cartItem->qty = $qty;
        }else{
            $cartItem->qty = $cartItem->qty + $qty;
        }
        $cartItem->save();

        $cartItems = CartModel::select(DB::raw('SUM(qty) as total_qty'))
                              ->where('id_user',$userId)
                              ->first();

        $responseData['state'] = "success";
        $responseData['totalItems'] = $cartItems->total_qty;
        $responseData['addItem']['number'] = $qty;

        return response()->json($responseData);
    }

}

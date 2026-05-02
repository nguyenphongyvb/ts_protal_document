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

use App\Models\FavoriteModel;



use App\Http\Controllers\Front\General\FrontContentManeger;
class FeatureFavorite extends FrontContentManeger
{
    function __construct(){

    }

    public function toggleItem(Request $request){
        $userId = Auth::id();

        $productId = $request->id;

        $responseData['addItem']['info'] = ProductModel::select('*')
                                                        ->where('id',$productId)
                                                        ->first();
        if(!$responseData['addItem']['info']){
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không đúng id";
            return response()->json($responseData);
        }

        $favoriteItem = FavoriteModel::where('id_user',$userId)
                                     ->where('id_product',$productId)
                                     ->first();

        if(!$favoriteItem){
            $favoriteItem = new FavoriteModel;
            $favoriteItem->id_user = $userId;
            $favoriteItem->id_product = $productId;
            $favoriteItem->save();

            $responseData['status'] = true;

        }else{
            $favoriteItem->delete();

            $responseData['status'] = null;

        }


        $responseData['state'] = "success";

        return response()->json($responseData);
    }

}

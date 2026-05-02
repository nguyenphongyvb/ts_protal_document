<?php

namespace App\Http\Controllers\Front;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\RatingProductModel;

use App\Contracts\Repositories\ProductRepoContract;
use App\Repositories\ProductRepo;

use App\Http\Controllers\Front\General\FrontContentManeger;
class FrontRatingFeature extends FrontContentManeger
{
    private ProductRepoContract $productRepo;

    function __construct(){
        $this->productRepo = new ProductRepo();
        parent::__construct();
    }

    //Add
    public function addRating(Request $request){
        if(!Auth::check()){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="authentication is not valid";
            return response()->json($responseData);
        }

        $userID = Auth::id();
        $newRating = new RatingProductModel;
        $newRating->product_id = $request->item_id;
        $newRating->user_id = $userID;
        $newRating->point = $request->point;
        $newRating->message = htmlspecialchars($request->message);
        $newRating->save();

        $isWholesaler = false;
        if(Auth::check() && Auth::user()->unlock(103)){
            $isWholesaler = true;
        }
        $responseData = $this->productRepo->getActivedMasterProduct($request->item_id, 'id', $isWholesaler);

        return response()->json($responseData);
    }

    public function updateRating(Request $request){
        if(!Auth::check()){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="authentication is not valid";
            return response()->json($responseData);
        }

        $userID = Auth::id();
        $newRating = RatingProductModel::where('product_id',$request->item_id)->where('user_id',$userID)->first();
        if(!$newRating){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="no record";
            return response()->json($responseData);
        }

        $newRating->message = htmlspecialchars($request->message);
        $newRating->save();

        $isWholesaler = false;
        if(Auth::check() && Auth::user()->unlock(103)){
            $isWholesaler = true;
        }
        $responseData = $this->productRepo->getActivedMasterProduct($request->item_id, 'id', $isWholesaler);
        return response()->json($responseData);
    }

    public function updateRatingByAdmin(Request $request){
        if(!Auth::check()){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="authentication is not valid";
            return response()->json($responseData);
        }

        $newRating = RatingProductModel::where('id',$request->rating_id)->first();
        if(!$newRating){
            $responseData["error"]  = true;
            $responseData["error_message"]  ="no record";
            return response()->json($responseData);
        }

        $newRating->message = htmlspecialchars($request->message);
        $newRating->save();

        $isWholesaler = false;
        if(Auth::check() && Auth::user()->unlock(103)){
            $isWholesaler = true;
        }
        $responseData = $this->productRepo->getActivedMasterProduct($newRating->item_id, 'id', $isWholesaler);
        return response()->json($responseData);
    }
}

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


use App\Models\MetaPageModel;
use App\Models\BannerModel;


use App\Models\ProductLv1Model;
use App\Models\ProductModel;

use App\Models\ProfileAddressModel;
use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\AddressBlockModel;


use App\Http\Requests\Front\ProfileBookRequest;



use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;

class FeatureProfileAddress extends FrontContentManeger
{
    private OrderOrderRepoContract $orderOrderRepo;

    function __construct(){
        $this->orderOrderRepo = new OrderOrderRepo();

        parent::__construct();

    }
    public function index(Request $request){

        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());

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
            ['title' => 'Sổ địa chỉ nhận hàng']
        );


        $addressBook = ProfileAddressModel::getAddressBook(Auth::id());

        $cities = json_encode(AddressCityModel::select("id","name")->orderBy('no',"desc")->orderBy('name',"asc")->get());
        $dictricts = json_encode(AddressDictrictModel::select("id","name","id_city")->orderBy('name',"asc")->get());
        $blocks = json_encode(AddressBlockModel::select("id","name","id_dictrict")->orderBy('name',"asc")->get());
        $cities = str_replace("'","\'",$cities);
        $dictricts = str_replace("'","\'",$dictricts);
        $blocks = str_replace("'","\'",$blocks);

        return view('front.pages.address_book',[
            'metaHead' => $metaHead,
            'static' => $this->static,
            'breadcrumb' => $breadcrumb,

            'cart' => $cart,
            'addressBook' => $addressBook,
            'cities' => $cities,
            'dictricts' => $dictricts,
            'blocks' => $blocks,

        ]);
    }

    public function getItem(Request $request){
        $userId = Auth::id();

        $idAddress = $request->id;

        $addressItem = ProfileAddressModel::getAddress($idAddress);

        if(!$addressItem){
            $responseData['state'] = "error";
            $responseData['message'] = "địa chỉ không tồn tại";
            return response()->json($responseData);
        }

        $responseData['state'] = "success";
        $responseData['item'] = $addressItem;


        return response()->json($responseData);
    }
    public function addItem(Request $request){
        $validator = new ProfileBookRequest();
        $validData = Validator::make($request->all(),$validator->rules(),$validator->messages());
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $userId = Auth::id();

        $check = ProfileAddressModel::where('id_user',$userId)->first();

        $address = new ProfileAddressModel();

        if(!$check){
            $address->default = 1;

        }else{
            if($request->default){
                $oldDefaultItem = ProfileAddressModel::where('id_user',$userId)
                                                     ->where('default',1)
                                                     ->first();
                $oldDefaultItem->default = 0;
                $oldDefaultItem->save();

            }
            $address->default = ($request->default)? 1 : 0;
        }

        $address->id_user = $userId;
        $address->id_city = $request->id_city;
        $address->id_dictrict = $request->id_dictrict;
        $address->id_block = $request->id_block;
        $address->line_one = htmlspecialchars($request->line_one);
        $address->receiver_name = htmlspecialchars($request->receiver_name);
        $address->receiver_phone = htmlspecialchars($request->receiver_phone);
        $address->type = $request->type;

        $address->save();

        $newAddress = ProfileAddressModel::getAddress($address->id);

        $responseData['state'] = "success";
        $responseData['newAddress'] = $newAddress;

        if(isset($oldDefaultItem)){
            $responseData['oldDefaultAddress']['id'] = $oldDefaultItem->id;
        }



        return response()->json($responseData);
    }

    public function modifyItem(Request $request){
        $validator = new ProfileBookRequest();
        $validData = Validator::make($request->all(),$validator->rules(),$validator->messages());
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $userId = Auth::id();
        $addressId = $request->id;

        $address = ProfileAddressModel::where('id',$addressId)
                                      ->where('id_user',$userId)
                                      ->first();

        if(!$address){
            $responseData['state'] = "errors";
            $responseData['massage'] = "địa chỉ không tồn tại";
        }

        if(!$address->default){
            $responseData['no_default'] = 'yes';
            if($request->default){
                $responseData['change_default'] = 'yes';

                $oldDefaultItem = ProfileAddressModel::where('id_user',$userId)
                                                      ->where('default',1)
                                                      ->first();
                $oldDefaultItem->default = 0;
                $oldDefaultItem->save();

                $address->default = 1;

            }
        }

        $address->id_user = $userId;
        $address->id_city = $request->id_city;
        $address->id_dictrict = $request->id_dictrict;
        $address->id_block = $request->id_block;
        $address->line_one = htmlspecialchars($request->line_one);
        $address->receiver_name = htmlspecialchars($request->receiver_name);
        $address->receiver_phone = htmlspecialchars($request->receiver_phone);
        $address->type = $request->type;

        $address->save();

        $modifyAddress = ProfileAddressModel::getAddress($address->id);

        $responseData['state'] = "success";
        $responseData['modifyAddress'] = $modifyAddress;

        if(isset($oldDefaultItem)){
            $responseData['oldDefaultAddress']['id'] = $oldDefaultItem->id;
        }

        return response()->json($responseData);
    }

    public function deleteItem(Request $request){
        $userId = Auth::id();

        $idAddress = $request->id;

        $addressItem = ProfileAddressModel::where('id_user',$userId)
                                          ->where('id',$idAddress)
                                          ->first();

        if(!$addressItem){
            $responseData['state'] = "error";
            $responseData['message'] = "địa chỉ không tồn tại";
            return response()->json($responseData);
        }

        $changeDefault = false;
        if($addressItem->default)
            $changeDefault = true;

        $addressItem->delete();

        if($changeDefault){
            $defaultAddressItem = ProfileAddressModel::where('id_user',$userId)
                                                     ->first();
            if($defaultAddressItem){
                $defaultAddressItem->default = 1;
                $defaultAddressItem->save();
            }
        }

        if(isset($defaultAddressItem))
            $responseData['newDefault']['id'] = $defaultAddressItem->id;

        $responseData['removedItem']['id'] = $idAddress;
        $responseData['state'] = "success";

        return response()->json($responseData);
    }

    public function changeDefaultItem(Request $request){
        $userId = Auth::id();
        $idAddress =  $request->id;

        $oldDefaultItem = ProfileAddressModel::where('id_user',$userId)
                                             ->where('default',1)
                                             ->first();
        $oldDefaultItem->default = 0;
        $oldDefaultItem->save();


        $newDefaultAddress = ProfileAddressModel::where('id_user',$userId)
                                             ->where('id',$idAddress)
                                             ->first();
        $newDefaultAddress->default = 1;
        $newDefaultAddress->save();

        ProfileAddressModel::where('id_user',$userId)->update(['default' => 0]);

        ProfileAddressModel::where('id_user',$userId)
                           ->where('id',$idAddress)
                           ->update(['default' => 1]);


        $responseData['state'] = "success";
        $responseData['oldDefaultAddress']['id'] = $oldDefaultItem->id;
        $responseData['newDefaultAddress']['id'] = $newDefaultAddress->id;

        return response()->json($responseData);
    }
}

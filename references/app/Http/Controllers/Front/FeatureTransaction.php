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
use Mail;


use App\Api\GiaoHang\GiaoHangTietKiem;
use App\Api\GiaoHang\ViettelPost;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Events\NewTransactionEvent;
use App\Models\MetaPageModel;
use App\Models\BannerModel;


use App\Models\ProductLv1Model;
use App\Models\ProductModel;
use App\Models\ProfileAddressModel;


use App\Models\OrderTransactionModel;
use App\Models\OrderTransactionDetailModel;
use App\Models\OrderTransactionStateModel;

use App\Models\CommonIndicesModel;
use App\Models\User;




use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Models\AddressBlockModel;
use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\DeliveryModel;
use App\Models\OrderCartModel;
use App\Models\UserModel;
use App\Models\ViettelMapNationalCodeDistrictModel;
use App\Models\ViettelMapNationalCodeModel;
use App\Repositories\OrderOrderRepo;
use App\Services\GiaoHangNhanh\GiaoHangNhanhAddressService;
use App\Services\GiaoHangNhanh\GiaoHangNhanhPriceService;
use App\Services\GiaoHangNhanh\GiaoHangNhanhSyncService;
use App\Services\Ghtk\GHTKService;
use App\Services\ViettelPost\ViettelPostgetAddressStoreService;
use App\Services\ViettelPost\ViettelPostgetPriceService;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Log;
use stdClass;

class FeatureTransaction extends FrontContentManeger
{
    private ViettelPostgetPriceService $ViettelPostGetPrice;
    // private ViettelPostgetAddressStoreService $ViettelPostGetAddressStore;
    private GHTKService $GHTKservice;
    private GiaoHangNhanhPriceService $ghnPrice;
    private GiaoHangNhanhAddressService $ghnAddressService;
    private OrderOrderRepoContract $orderOrderRepo;

    public function __construct()
    {
        $this->ViettelPostGetPrice = new ViettelPostgetPriceService();
        // $this->ViettelPostGetAddressStore = new ViettelPostgetAddressStoreService();
        $this->GHTKservice = new GHTKService();
        $this->ghnPrice = new GiaoHangNhanhPriceService();
        $this->ghnAddressService = new GiaoHangNhanhAddressService();
        $this->orderOrderRepo = new OrderOrderRepo();
        parent::__construct();
    }

    public function index(Request $request)
    {
        $addressDefault = ProfileAddressModel::getDefaultAddress(Auth::id());
        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());
        $cartid =  OrderCartModel::where('id_user',$cart->details[0]->id_user)->first()->id;
        $userEmail = UserModel::where('id',$cart->details[0]->id_user)->first()->email;
        $createdAt = $cart->details[0]->created_at->toDateString();
        $infoOder = new stdClass();
        $infoOder -> merchant_id = "654857030";
        $infoOder -> order_id = $cartid;
        $infoOder -> email = $userEmail;
        $infoOder -> delivery_country = 'vi';
        $infoOder -> estimated_delivery_date = $createdAt;
        $urlPage = request()->path();

        $addressBook = ProfileAddressModel::where('id_user', Auth::id())
            ->where('default', '!=', 1)
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $idsToKeep = $addressBook->pluck('id')->toArray();
        ProfileAddressModel::where('id_user', Auth::id())
            ->whereNotIn('id', $idsToKeep)
            ->where('default', '!=', 1)
            ->delete();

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
            ['title' => 'Thanh toán']
        );
        $cities = json_encode(AddressCityModel::select("id", "name")->orderBy('no', "desc")->orderBy('name', "asc")->get());
        $dictricts = json_encode(AddressDictrictModel::select("id", "name", "id_city")->orderBy('name', "asc")->get());
        $blocks = json_encode(AddressBlockModel::select("id", "name", "id_dictrict")->orderBy('name', "asc")->get());
        $cities = str_replace("'", "\'", $cities);
        $dictricts = str_replace("'", "\'", $dictricts);
        $blocks = str_replace("'", "\'", $blocks);

        $delivery = null;
        if ($addressDefault) {
            $giaoHangTietKiem = new GiaoHangTietKiem();
            $getdeclaredPriceGHTK = $this->GHTKservice->declaredPrice($cart->totalAmount, $giaoHangTietKiem->getDeliveryInfo($cart, $addressDefault)->fee->ship_fee_only);
            $districtID = $addressDefault->dictrict->id;
            $cityID = $addressDefault->city->id;
            // $viettelPostCity = ViettelMapNationalCodeModel::where('id', $cityID)->first();
            // $viettelPostDistrict = ViettelMapNationalCodeDistrictModel::where('id', $districtID)->first();

            // $AddressStore = $this->ViettelPostGetAddressStore->buildData();
            // $senderAddress = [
            //     'province' => $AddressStore[0]['provinceId'],
            //     'district' => $AddressStore[0]['districtId']
            // ];
            // $receiverAddress = [
            //     'province' => $viettelPostCity->viettelpost_code,
            //     'district' => $viettelPostDistrict->viettelpost_district_code
            // ];
            $oderDetail = [
                'weight' => $cart->totalWeight,
            ];
            // $getPriceViettelPost = $this->ViettelPostGetPrice->buildData(
            //     $oderDetail,
            //     $senderAddress,
            //     $receiverAddress
            // );
            // $getdeclaredPriceViettelPost =
            //     $this->ViettelPostGetPrice->declaredPrice($cart->totalAmount, $getPriceViettelPost["0"]["MONEY_TOTAL"]);

            }
        $deliverysMethods = DeliveryModel::where('code', '!=', 'VTPOST')->get();
        $deliverysUnits = [];
        if ($addressDefault) {
            foreach ($deliverysMethods as $deli) {
                $linkImg = "";
                // if ($deli->code == 'VTPOST') {
                //     $price = $addressDefault ? $getdeclaredPriceViettelPost :  0;
                //     $linkImg = '/assets/images/svg/logoviettelpostred.svg';
                // }
                if ($deli->code == 'GHTK') {
                    $price = $addressDefault ?  $this->GHTKservice->declaredPrice($cart->totalAmount, $giaoHangTietKiem->getDeliveryInfo($cart, $addressDefault)->fee->ship_fee_only) : 0;
                    $linkImg = '/assets/images/svg/logoghtk.svg';
                }
                if ($deli->code == 'GHN') {
                    $priceData = $this->ghnPrice->declaredPrice($cart->totalAmount, $this->ghnPrice->getPrice($cart, $addressDefault)['data']['total']);
                    if ($priceData === null) {
                        continue;
                    }
                    $price = $addressDefault ? $priceData : 0;
                    $linkImg = '/assets/images/svg/giaohangnhanh.svg';
                }
                $deliverysUnit["code"] = $deli->code;
                $deliverysUnit["name"] = $deli->name;
                $deliverysUnit["description"] = $deli->description;
                $deliverysUnit["linkImg"] = $linkImg;
                $deliverysUnit["price"] = $price;
                array_push($deliverysUnits, $deliverysUnit);
            }
        }
        return view('front.pages.payment', [
            'metaHead' => $metaHead,
            'static' => $this->static,
            'breadcrumb' => $breadcrumb,
            'cart' => $cart,
            'addressDefault' => $addressDefault,
            'deliverysUnits' => $deliverysUnits,
            'imagesProductDir' => $imagesProductDir,
            'cities' => $cities,
            'dictricts' => $dictricts,
            'blocks' => $blocks,
            'evaluate' => $infoOder,
            'addressBook' => $addressBook,
        ]);
    }

    public function createTransaction(Request $request)
    {
        $shipMethod = $request->ship_method;

        $addressDefault = ProfileAddressModel::getDefaultAddress(Auth::id());
        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());
        $giaoHangTietKiem = new GiaoHangTietKiem();
        $getdeclaredPriceGHTK = $this->GHTKservice->declaredPrice($cart->totalAmount, $giaoHangTietKiem->getDeliveryInfo($cart, $addressDefault)->fee->ship_fee_only);

        //transactio
        $transaction = new OrderTransactionModel();
        $transaction->user_id = Auth::id();
        $transaction->code = $this->getNumberOrder();

        //xu ly lay dia chi ,1 la ViettelPost 2 la ghtk
        // if ($shipMethod === "VTPOST") {
        //     $AddressStore = $this->ViettelPostGetAddressStore->getDatastore();
        //     //Lay gia viettelpost
        //     $districtID = $addressDefault->dictrict->id;
        //     $cityID = $addressDefault->city->id;
        //     $viettelPostCity = ViettelMapNationalCodeModel::where('id', $cityID)->first();
        //     $viettelPostDistrict = ViettelMapNationalCodeDistrictModel::where('id', $districtID)->first();
        //     //goi service truyen gia tri cart vao

        //     $AddressStores = $this->ViettelPostGetAddressStore->buildData();
        //     $senderaddress = [
        //         'province' => $AddressStores[0]['provinceId'],
        //         'district' => $AddressStores[0]['districtId']
        //     ];
        //     $receiveraddress = [
        //         'province' => $viettelPostCity->viettelpost_code,
        //         'district' => $viettelPostDistrict->viettelpost_district_code
        //     ];
        //     $oderdetail = [
        //         'weight' => $cart->totalWeight,
        //     ];
        //     $getPriceViettelPost = $this->ViettelPostGetPrice->buildData(
        //         $oderdetail,
        //         $senderaddress,
        //         $receiveraddress
        //     );
        //     $getdeclaredPriceViettelPost = $this->ViettelPostGetPrice->declaredPrice($cart->totalAmount, $getPriceViettelPost["0"]["MONEY_TOTAL"]);
        //     $shipCost = $getdeclaredPriceViettelPost;
        // } else
         if ($shipMethod === "GHTK") {
            $AddressStore = $this->GHTKservice->getGHTKdata($cart, $addressDefault);
            $shipCost =  $getdeclaredPriceGHTK;
        } else if ($shipMethod === "GHN") {
            $AddressStore = $this->ghnAddressService->buildDataStore();
            $shipCost = $this->ghnPrice->declaredPrice($cart->totalAmount, $this->ghnPrice->getPrice($cart, $addressDefault)['data']['total']);
        }
        $transaction->pick_store_id = $AddressStore['groupaddressId'];
        $transaction->pick_store_adress = $AddressStore['address'];
        $transaction->pick_store_name = $AddressStore['name'];
        $transaction->pick_store_phone = $AddressStore['phone'];

        $transaction->receiver_name = $addressDefault->receiver_name;
        $transaction->receiver_phone = $addressDefault->receiver_phone;
        $transaction->destination_city = $addressDefault->city->name;
        $transaction->destination_dictrict = $addressDefault->dictrict->name;
        $transaction->destination_block = $addressDefault->block->name;
        $transaction->destination_line_one = $addressDefault->line_one;
        $transaction->destination_type = $addressDefault->type;
        $transaction->delivery_unit_code = $shipMethod;
        $transaction->payment_method = "COD";
        $transaction->ship_cost = $shipCost;
        $transaction->total_amount = $cart->totalAmount;
        $transaction->total_weight = $cart->totalWeight;
        $transaction->order_discount = $cart->discountOrder;
        $transaction->save();


        //state
        $transactionState = new OrderTransactionStateModel();
        $transactionState->id_transaction = $transaction->id;
        $transactionState->id_user = Auth::id();
        $transactionState->code = 1;
        $transactionState->name = "Chờ xác nhận";
        $transactionState->save();

        //details
        foreach ($cart->details as $item) {
            $transactionDetail = new OrderTransactionDetailModel();
            $transactionDetail->id_transaction = $transaction->id;
            $transactionDetail->id_product = $item->id_product;
            $transactionDetail->name = ($item->info->attribute) ? ($item->info->title . " (" . $item->info->attribute->value . ")") : $item->info->title;
            $transactionDetail->unit = $item->info->units['default']->unit;
            $transactionDetail->qty = $item->qty;
            $transactionDetail->price = $item->info->targetedPrice;
            $transactionDetail->item_discount = $item->item_discount;
            $transactionDetail->save();
        }
        $transactionDetails = OrderTransactionDetailModel::where('id_transaction', $transaction->id)->get();

        $user = Auth::user();
        $newTransactionSendMail = [
            'user' => $user,
            'transaction' => $transaction,
            'transactionState' => $transactionState,
            'transactionDetails' => $transactionDetails
        ];
        event(new NewTransactionEvent($newTransactionSendMail));
        //release cart
        $cart = $this->orderOrderRepo->deleteCart(Auth::id());
        $responseData["state"] = "successed";
        return response()->json($responseData);
    }

    function storeNewTransaction()
    {
    }
    function getNumberOrder()
    {
        //get old
        $oldDate = CommonIndicesModel::where('code', 'order_invoice_number')->first();
        if (!$oldDate) {
            $oldDate = new CommonIndicesModel;
            $oldDate->code = "order_invoice_number";
            $oldDate->value = (float) date('ymd') * 10000;
            $oldDate->save();
        }

        $paper_number = (float) date('ymd') * 10000;

        if ($paper_number <= $oldDate->value)
            $paper_number = (float) $oldDate->value + 1;
        else
            $paper_number++;

        //update old value
        $oldDate->value = $paper_number;
        $oldDate->save();
        unset($oldDate);

        return $paper_number;
    }
}

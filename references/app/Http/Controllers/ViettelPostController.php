<?php

namespace App\Http\Controllers;

use App\Api\GiaoHang\GiaoHangTietKiem;
use App\Services\ViettelPost\ViettelPostgetCitiesService;
use App\Api\GiaoHang\ViettelPost;
use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\OrderTransactionModel;
use App\Models\OrderTransactionStateModel;
use App\Models\ViettelMapNationalCode;
use App\Models\ViettelMapNationalCodeDistrict;

use App\Models\ViettelPostCitiesModel;
use App\Models\ViettelPostDistrictsModel;
use App\Repositories\OrderTransactionRepo;
use App\Services\ViettelPost\ViettelPostgetAddressStore;
use App\Services\ViettelPost\ViettelPostgetAddressStoreService;
use Illuminate\Http\Request;
use App\Services\ViettelPost\ViettelPostgetCities;
use App\Services\ViettelPost\ViettelPostgetDistrictService;
use App\Services\ViettelPost\ViettelPostgetPriceService as ViettelPostViettelPostgetPriceService;
use App\Services\ViettelPost\ViettelPostgetPriceWithTextService;
use App\Services\ViettelPost\ViettelPostGetTokenService as ViettelPostViettelPostGetTokenService;
use App\Services\ViettelPost\ViettelPostNadressService;
use Google\Service\Bigquery\TransactionInfo;
use Google\Service\Dfareporting\City;
use ViettelPostDistricts;
use ViettelPostgetPriceService;
use ViettelPostGetTokenService;

class ViettelPostController extends Controller
{
    private ViettelPostgetCitiesService $ViettelPostService;
    private ViettelPostgetDistrictService $ViettelPostDistrictService;
    private ViettelPostViettelPostgetPriceService $ViettelPostGetPrice;
    private ViettelPostgetAddressStoreService $ViettelPostGetAddressStore;
    private ViettelPostgetPriceWithTextService $ViettelPostGetPriceWithTextService;
    private OrderTransactionRepo $orderTransactionRepo;

    public function __construct()
    {
        $this->orderTransactionRepo = new OrderTransactionRepo();
        $this->ViettelPostService = new ViettelPostgetCitiesService();
        $this->ViettelPostDistrictService = new ViettelPostgetDistrictService();
        $this->ViettelPostGetPrice = new ViettelPostViettelPostgetPriceService();
        $this->ViettelPostGetAddressStore = new ViettelPostgetAddressStoreService();
        $this->ViettelPostGetPriceWithTextService = new ViettelPostgetPriceWithTextService();
    }
    public function syncCity()
    {
        $ViettelPostCities =  $this->ViettelPostService->getAllCitysProvinces();
        $this->ViettelPostService->saveCities($ViettelPostCities["data"]);
    }
    public function synDistrict()
    {
        $data = $this->ViettelPostDistrictService->getAllDistrictProvinces();
        $this->ViettelPostDistrictService->saveDistrict($data);
    }
    public function synMapViettelPostCities()
    {
        $ViettelPostMapCities = $this->ViettelPostService->compareCitiesName();
        $this->ViettelPostService->saveCitiesMap($ViettelPostMapCities);
    }
    public function synMapViettelPostDistricts()
    {
        $this->ViettelPostDistrictService->ViettelPost_Map_District();
    }
    public function getPriceViettel()
    {
        $data = $this->ViettelPostGetPrice->buildData(7500, 5000, 1, 2, 49, 557);
        dd($data);
    }
    public function getAddressStore()
    {
        $data = $this->ViettelPostGetAddressStore->buildData();
        dd($data);
    }
    public function tesstdata(){
        $data = $this->ViettelPostGetAddressStore->getDatastore();
        dd($data);
    }
    public function tesstPriceText(){
        $transaction = OrderTransactionRepo::getFullInfoTransaction(5);
        $getPricetext = $this->ViettelPostGetPriceWithTextService->getPriceWithText($transaction) ;
        dd($getPricetext);
    }
    public function testthuoctinhghtk(){
        // $transaction = OrderTransactionModel::getFullInfoTransaction(5);
        // $giaoHangTietKiem = new GiaoHangTietKiem();
        // $delivery = $giaoHangTietKiem->getDeliveryInfoAdmin($transaction);
        // dd($delivery->fee->ship_fee_only);
        $transaction = OrderTransactionModel::where('id', 39)->first();
        dd($transaction);
    }
    public function priceWithTextTesting($transaction){
        $transaction = $this->orderTransactionRepo->getFullInfoTransaction(127);
        $this->ViettelPostGetPriceWithTextService->getPriceWithText($transaction);
    }
}

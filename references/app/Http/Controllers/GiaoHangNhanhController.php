<?php

namespace App\Http\Controllers;

use App\Events\SendMailEvent;
use App\Repositories\OrderTransactionRepo;
use App\Services\GiaoHangNhanh\GiaoHangNhanhAddressService;
use App\Services\GiaoHangNhanh\GiaoHangNhanhMapAddressService;
use App\Services\GiaoHangNhanh\GiaoHangNhanhPriceService;
use App\Services\GiaoHangNhanh\GiaoHangNhanhServiceTypeId;
use App\Services\GiaoHangNhanh\GiaoHangNhanhSyncService;
use Illuminate\Support\Facades\Log;

class GiaoHangNhanhController extends Controller
{
    private GiaoHangNhanhPriceService $giaoHangNhanhPrice;
    private GiaoHangNhanhSyncService $giaoHangNhanhSync;
    private GiaoHangNhanhAddressService $giaoHangNhanhAddress;
    private GiaoHangNhanhMapAddressService $giaoHangNhanhMap;
    private GiaoHangNhanhServiceTypeId $giaoHangNhanhServiceTypeId;
    public function __construct()
    {
        $this->giaoHangNhanhPrice = new GiaoHangNhanhPriceService();
        $this->giaoHangNhanhSync = new GiaoHangNhanhSyncService();
        $this->giaoHangNhanhAddress = new GiaoHangNhanhAddressService();
        $this->giaoHangNhanhMap = new GiaoHangNhanhMapAddressService();
        $this->giaoHangNhanhServiceTypeId = new GiaoHangNhanhServiceTypeId();
    }
    public function getCityGHNProvince()
    {
        $data = $this->giaoHangNhanhSync->getNhanhCity();
        $dataBuild = $this->giaoHangNhanhSync->buildDataCity($data);
        dd($dataBuild);
    }
    public function syncCityGhn()
    {
        $data =  $this->giaoHangNhanhSync->getNhanhCity();
        $dataBuild = $this->giaoHangNhanhSync->buildDataCity($data);
        $this->giaoHangNhanhSync->saveCities($dataBuild);
    }
    public function getDistrictGhnProvince()
    {
        $data = $this->giaoHangNhanhSync->getNhanhDistrict();
        Log::info($data);
        $dataBuild = $this->giaoHangNhanhSync->buildDataDistrict($data);
        dd($dataBuild);
    }
    public function syncDistrictGhn()
    {
        $data = $this->giaoHangNhanhSync->getNhanhDistrict();
        $dataBuild = $this->giaoHangNhanhSync->buildDataDistrict($data);
        $this->giaoHangNhanhSync->saveDistricts($dataBuild);
    }
    public function syncWardGhn()
    {
        $this->giaoHangNhanhSync->pushWardJob();
    }
    public function syncMapCity()
    {
        $data = $this->giaoHangNhanhMap->compareCityNames();
        $this->giaoHangNhanhMap->saveCitiesMap($data);
    }
    public function syncMapDistrict()
    {
        $dataa = $this->giaoHangNhanhMap->ghnMapDistrict();
        dd($dataa);
    }
    public function testWardMap()
    {
        $data = $this->giaoHangNhanhMap->ghnMapWards();
        dd($data);
    }
    public function jobMapWard()
    {
        $this->giaoHangNhanhMap->pushWardMapJob();
    }
    public function testPrice()
    {
        $transaction = OrderTransactionRepo::getFullInfoTransaction(5);
        $data = $this->giaoHangNhanhPrice->getPriceWithText($transaction);
        dd($data);
    }
    public function testStoreAddress()
    {
        $data = $this->giaoHangNhanhAddress->getStoreAddress();
        dd($data);
    }
    public function testBuilData()
    {
        $shopid = 97331;
        $addressTransaction = [
            'from_district_id' => 1459,
            'to_district_id'   => 1819
        ];
        $data = $this->giaoHangNhanhServiceTypeId->buildDataServiceId($shopid, $addressTransaction);

        dd($data);
    }
}

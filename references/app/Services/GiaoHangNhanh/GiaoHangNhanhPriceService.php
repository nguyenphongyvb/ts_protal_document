<?php

namespace App\Services\GiaoHangNhanh;

use App\Api\GiaoHang\GiaoHangNhanh;
use App\Models\AddressBlockModel;
use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\GiaoHangNhanhDistrictModel;
use App\Models\GiaoHangNhanhMapCityModel;
use App\Models\GiaoHangNhanhMapDistrictModel;
use App\Models\GiaoHangNhanhMapWardsModel;

class GiaoHangNhanhPriceService
{
    public GiaoHangNhanh $GiaoHangNhanh;
    public GiaoHangNhanhAddressService $address;
    public GiaoHangNhanhServiceService $serviceId;

    public function __construct()
    {
        $this->address = new GiaoHangNhanhAddressService();
        $this->GiaoHangNhanh = new GiaoHangNhanh();
        $this->serviceId = new GiaoHangNhanhServiceService();
    }
    public function getPriceWithText($transaction)
    {
        $toCityName =  $transaction->destination_city;
        $toCityGhn = GiaoHangNhanhMapCityModel
            ::with('nationCity')
            ->where('name', $toCityName)
            ->first();

        $toDistrictName =  $transaction->destination_dictrict;
        $toDistrictGhn = GiaoHangNhanhMapDistrictModel
            ::where('national_city_code', $toCityGhn->nationCity->id)
            ->where('name_district', $toDistrictName)
            ->first();
        $toWardName =  $transaction->destination_block;
        $toWardGhn = GiaoHangNhanhMapWardsModel
            ::where('district_map_id', $toDistrictGhn->id)
            ->where('ward_name', $toWardName)
            ->first();
        $transactionPickStore = $this->address->buildDataStore();
        $addressParts = explode(", ", $transactionPickStore['address']);
        $thanhPho = array_pop($addressParts);
        $huyen = array_pop($addressParts);
        $xa = array_pop($addressParts);
        $fromDistrictName = $huyen;
        $fromCityGhn = GiaoHangNhanhMapCityModel::where('name','like', '%'.$thanhPho.'%')->first();
        $fromDistrictGhn = GiaoHangNhanhMapDistrictModel
            ::where('ghn_city_code', $fromCityGhn->ghn_code)
            ->where('name_district', 'like', '%'. $fromDistrictName)
            ->first();
        $fromWardName = $xa;
        $fromWardGhn = GiaoHangNhanhMapWardsModel
            ::where('district_map_id', $fromDistrictGhn->id)
            ->where('ward_name', 'like', '%'. $fromWardName)
            ->first();
        $addressTransaction = [];
        $addressTransaction['from_district_id'] = (int) $fromDistrictGhn->ghn_district_code;
        $addressTransaction['from_ward_code'] =  $fromWardGhn->ward_ghn_code;
        $addressTransaction['to_district_id'] = (int) $toDistrictGhn->ghn_district_code;
        $addressTransaction['service_id'] =  $this->getServiceType($addressTransaction);
        $addressTransaction['to_ward_code'] = $toWardGhn->ward_ghn_code;
        $addressTransaction['weight'] = (int) $transaction->total_weight;
        $shipPrice = $this->GiaoHangNhanh->getPrice($addressTransaction);
        return $shipPrice;
    }
    public function getPrice($cart, $addressDefault)
    {
        $fromAddress = $this->address->getStoreAddress();
        $fromAddres  = $fromAddress['data']['shops'][0];
        $districtId = $fromAddres['district_id'];
        $wardCode = $fromAddres['ward_code'];
        $mapGhnCity  = GiaoHangNhanhDistrictModel
            ::where('district_id',
            $fromAddress['data']['shops'][0]['district_id'])
            ->first();
        $nationalDistrict = AddressDictrictModel::where('id', $addressDefault->id_dictrict)->first();
        $mapNationalDistrict  = GiaoHangNhanhMapDistrictModel
            ::where('national_district_code',
            $nationalDistrict->code)
            ->first();
        $nationalWard = AddressBlockModel::where('id', $addressDefault->id_block)->first();

        $mapWardAddress = GiaoHangNhanhMapWardsModel::where('ward_national_code', $nationalWard->code)->first();

        $addressTransaction = [];
        $addressTransaction['from_district_id'] = $districtId;
        $addressTransaction['from_ward_code'] = $wardCode;
        $addressTransaction['to_district_id'] = intval($mapNationalDistrict->ghn_district_code);
        $addressTransaction['service_id'] = $this->getServiceType($addressTransaction);
        $addressTransaction['to_ward_code'] = $mapWardAddress->ward_ghn_code;
        $addressTransaction['weight'] = intval($cart->totalWeight);
        $shipPrice = $this->GiaoHangNhanh->getPrice($addressTransaction);
        return $shipPrice;
    }

    private function getServiceType($addressTransaction){
        $shopId = $this->address->buildDataStore();
        $serviceId = $this->serviceId->getServiceIdfromShopIdToCustomerAddress($shopId['groupaddressId'],$addressTransaction);
        return $serviceId;
    }
    public function declaredPrice($totalAmount, $shipCost){
        return $totalAmount*0.01 + $shipCost;
    }
}

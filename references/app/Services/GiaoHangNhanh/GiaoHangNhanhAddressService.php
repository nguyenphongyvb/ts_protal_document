<?php

namespace App\Services\GiaoHangNhanh;

use App\Api\GiaoHang\GiaoHangNhanh;

class GiaoHangNhanhAddressService{
    public GiaoHangNhanh $giaoHangNhanh;
    public GiaoHangNhanhSyncService $address;
    public function __construct()
    {
        $this->address = new GiaoHangNhanhSyncService();
        $this->giaoHangNhanh = new GiaoHangNhanh();
    }
    public function getStoreAddress(){
        $storeAddress = $this->giaoHangNhanh->getAddressStore();
        return $storeAddress;
    }
    public function buildDataStore(){
        $storeAddress = $this->getStoreAddress();
        $AddressStore =[];
        $AddressStore['groupaddressId'] = $storeAddress['data']['shops'][0]['_id'];
        $AddressStore['address'] = preg_replace(
            '/, Việt Nam$/i',
            '',
            $storeAddress['data']['shops'][0]['address']
        );
        $AddressStore['name'] = $storeAddress['data']['shops'][0]['name'];
        $AddressStore['phone'] = $storeAddress['data']['shops'][0]['phone'];
        return $AddressStore;
    }
}


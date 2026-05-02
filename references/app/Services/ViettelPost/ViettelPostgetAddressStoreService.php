<?php

namespace App\Services\ViettelPost;

use App\Api\GiaoHang\ViettelPost;

class ViettelPostgetAddressStoreService
{
    public ViettelPost $ViettelPost;
    public function __construct()
    {
        $this->ViettelPost = new ViettelPost();
    }
    public function getAddressStore()
    {
        return $this->ViettelPost->getAddressStore();
    }
    public function buildData()
    {
        $data = $this->getAddressStore();
        $arrayData = $data['data'];
        return $arrayData;
    }
    public function getDatastore()
    {
        $data = $this->buildData();
        $arrays = [];
        foreach($data as $dt){
            $arr = [
                "groupaddressId" => $dt['groupaddressId'],
                "name" => $dt['name'],
                "phone" => $dt['phone'],
                "address" => $dt['address'],
                "ship_method" => "VTPOST"
            ];
        array_push($arrays,$arr);
        }
        return $arrays[0];
    }
}

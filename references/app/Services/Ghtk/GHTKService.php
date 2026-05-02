<?php

namespace App\Services\Ghtk;

use App\Api\GiaoHang\GiaoHangTietKiem;

class GHTKService
{
    public GiaoHangTietKiem $GiaoHangTietKiem;
    public function __construct()
    {
        $this->GiaoHangTietKiem = new GiaoHangTietKiem();
    }
    public function getGHTKdata($cart, $addressDefault)
    {
        $delivery = $this->GiaoHangTietKiem->getDeliveryInfo($cart, $addressDefault);
        $data =json_decode(json_encode($delivery,1),1)['pick'];
        $array = [
            "groupaddressId" => $data['pick_address_id'],
            "name" => $data['pick_name'],
            "phone" => $data['pick_tel'],
            "address" => $data['address'],
            "ship_method" =>"GHTK"
        ];
        return $array;
    }
    public function declaredPrice($totalAmount, $shipCost){
        return $totalAmount*0.01 + $shipCost;
    }
}

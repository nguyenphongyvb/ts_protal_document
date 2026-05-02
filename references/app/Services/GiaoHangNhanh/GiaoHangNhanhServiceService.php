<?php

namespace App\Services\GiaoHangNhanh;

use App\Api\GiaoHang\GiaoHangNhanh;

class GiaoHangNhanhServiceService{
    public GiaoHangNhanh $giaoHangNhanh;
    public function __construct()
    {
        $this->giaoHangNhanh = new GiaoHangNhanh();
    }
    public function getServiceIdfromShopIdToCustomerAddress($shopid,$addressTransaction){
        $data =  $this->giaoHangNhanh->getServiceType($shopid,$addressTransaction);
        $desiredServiceTypeId = 2;
        $desiredElement = null;
        foreach ($data['data'] as $element) {
            if ($element['service_type_id'] == $desiredServiceTypeId) {
                $desiredElement = $element;
                break;
            }
        }
        return $desiredElement['service_id'];
    }
}


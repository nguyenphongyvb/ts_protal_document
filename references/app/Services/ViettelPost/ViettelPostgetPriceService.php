<?php

namespace App\Services\ViettelPost;

use App\Api\GiaoHang\ViettelPost;

class ViettelPostgetPriceService
{
    public ViettelPost $ViettelPost;
    public function __construct()
    {
        $this->ViettelPost = new ViettelPost();
    }
    public function getPrice($oderdetail, $senderaddress, $receiveraddres)
    {
        return $this->ViettelPost->getPrice($oderdetail, $senderaddress, $receiveraddres);
    }
    public function buildData($oderdetail, $senderaddress, $receiveraddress)
    {
        $oderdetail['order_service'] = $this->getOrderService($senderaddress, $receiveraddress);
        $data = $this->getPrice($oderdetail, $senderaddress, $receiveraddress);
        $priceData[] = $data['data'];
        return $priceData;
    }
    public function getOrderService($senderaddress, $receiveraddress){
        if($senderaddress['province'] == $receiveraddress['province']){
            return "PHS";
        }else{
            return "LCOD";
        }
    }
    public function declaredPrice($totalAount, $shipCost){
        return $totalAount*0.01 +  $shipCost;
    }
}

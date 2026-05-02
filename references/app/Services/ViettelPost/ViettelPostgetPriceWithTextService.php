<?php

namespace App\Services\ViettelPost;

use App\Api\GiaoHang\ViettelPost;

class ViettelPostgetPriceWithTextService
{
    public ViettelPost $ViettelPost;
    public function __construct()
    {
        $this->ViettelPost = new ViettelPost();
    }
    public function getPriceWithText($transaction){
        $transaction->order_service = $this->getOrderService($transaction);
        return $this->ViettelPost->getPriceWithText($transaction)['data']['MONEY_TOTAL_OLD'];
    }
    public function getOrderService($transaction){
        $cityCheck = $transaction->destination_city;
        $cityCheck = str_replace("Thành phố ", "", $cityCheck);
        $cityCheck = str_replace("Tỉnh ", "", $cityCheck);
        $arr = $transaction->pick_store_adress;

        if (strstr($arr, $cityCheck) !== false) {
            return "PHS";
        } else {
            return "LCOD";
        }
    }
    public function declaredPrice($totalAmount, $shipCost){
        return $totalAmount * 0.01 +  $shipCost;
    }
}

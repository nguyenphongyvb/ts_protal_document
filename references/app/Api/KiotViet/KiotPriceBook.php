<?php

namespace App\Api\KiotViet;

use App\Api\KiotViet\KiotGeneral;

class KiotPriceBook extends KiotGeneral
{
    private array $headers;
    const URL = "https://public.kiotapi.com/pricebooks/detail";
    const URLFORBASEPRICEUPDATE = "https://public.kiotapi.com/products";

    function __construct()
    {
        parent::__construct();
        $token = $this->getTokenAccess();
        $this->headers = array(
            "Retailer: " . $this->getStoreName(),
            "Authorization: Bearer " . $token
        );
    }

    public function updateItem($data)
    {
        $fullUrl = self::URL;
        $headers = $this->headers;
        $headers[] = "Content-Type: application/json";

        $jsonItemInfo = json_encode($data);

        $ch = curl_init($fullUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonItemInfo);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);
        return json_decode($result);
    }

    public function updateBasePrice($idKiotViet, $basePrice = null)
    {
        $headers = $this->headers;
        $headers[] = "Content-Type:application/json";
        $fullUrl = self::URLFORBASEPRICEUPDATE . '/' . $idKiotViet;

        $itemInfo = [];
        $itemInfo['touch'] = 1;
        if ($basePrice) {
            $itemInfo['basePrice'] = $basePrice;
        }

        $jsonItemInfo = json_encode($itemInfo);

        $ch = curl_init($fullUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonItemInfo);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);
        return json_decode($result);
    }
}

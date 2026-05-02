<?php

namespace App\Api\KiotViet;

use Illuminate\Support\Facades\Log;

use App\Api\KiotViet\KiotGeneral;

class KiotPriceBookManages extends KiotGeneral
{
    private array $headers;
    const URL = "https://public.kiotapi.com/pricebooks";

    function __construct()
    {
        parent::__construct();
        $token = $this->getTokenAccess();
        $this->headers = array(
            "Retailer: " . $this->getStoreName(),
            "Authorization: Bearer " . $token
        );
    }

    function getListPriceBook()
    {
        $headers = $this->headers;
        $fullUrl = self::URL;
        $ch = curl_init($fullUrl);

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return $result;
    }
}

<?php

namespace App\Api\Sendo;

use App\Api\Sendo\SendoGeneral;
class SendoProduct extends SendoGeneral
{
    private array $headers;
    const URL = "https://open.sendo.vn/api/partner/product";

    public function __construct(){
        parent::__construct();
        $token = $this->getTokenAccess();
        $this->headers = array(
            "Authorization: Bearer ".$token
        );
    }

    public function pushProductToSendo($itemInfo){

        $headers = $this->headers;
        $headers[] = "Content-Type:application/json";
        $fullUrl = self::URL;

        $jsonItemInfo = json_encode($itemInfo);

        $ch = curl_init($fullUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS,$jsonItemInfo);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result,true);
    }

    public function getProductBySKU($SKU){

        $headers = $this->headers;

        $data = array(
            "sku" => $SKU
        );
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => self::URL . "?" . http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HTTPHEADER => $headers,
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        return json_decode($response, 1);
    }

}

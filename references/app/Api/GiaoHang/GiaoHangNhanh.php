<?php

namespace App\Api\GiaoHang;

use Illuminate\Support\Facades\Log;

class GiaoHangNhanh
{
    private string $token;
    function __construct()
    {
        //production
        $this->token = env('GHN_TOKEN');
    }
    public function getCityProvince()
    {
        $ch = curl_init();
        $headers = array(
            'Content-Type: application/json',
            'Token: ' . $this->token
        );
        $url = "https://online-gateway.ghn.vn/shiip/public-api/master-data/province";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }
    public function getDistrict()
    {
        $ch = curl_init();
        $headers = array(
            'Content-Type: application/json',
            'Token: ' . $this->token
        );
        $url = "https://online-gateway.ghn.vn/shiip/public-api/master-data/district";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }
    public function getCityProvinc()
    {
        $ch = curl_init();
        $headers = array(
            'Content-Type: application/json',
            'Token: ' . $this->token
        );
        $url = "https://online-gateway.ghn.vn/shiip/public-api/master-data/province";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }


    public function getWard($districid)
    {
        $ch = curl_init();
        $headers = array(
            'Content-Type: application/json',
            'Token: ' . $this->token
        );
        $url = "https://online-gateway.ghn.vn/shiip/public-api/master-data/ward?district_id=" . $districid;
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }
    public function getPrice($addressTransaction)
    {
        $ch = curl_init();
        $headers = array(
            'Content-Type: application/json',
            'Token: ' . $this->token
        );
        $data = array(
            'from_district_id' => $addressTransaction['from_district_id'],
            'from_ward_code' => $addressTransaction['from_ward_code'],
            'service_id' => $addressTransaction['service_id'],
            'to_district_id' => $addressTransaction['to_district_id'],
            'to_ward_code' => $addressTransaction['to_ward_code'],
            'weight' => $addressTransaction['weight']
        );
        $url = "https://online-gateway.ghn.vn/shiip/public-api/v2/shipping-order/fee";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }

    public function getAddressStore()
    {
        $ch = curl_init();
        $headers = array(
            'Content-Type: application/json',
            'Token: ' . $this->token
        );
        $url = "https://online-gateway.ghn.vn/shiip/public-api/v2/shop/all";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }

    public function getServiceType($shopid,$addressTransaction)
    {
        $ch = curl_init();
        $headers = array(
            'Content-Type: application/json',
            'Token: ' . $this->token
        );
        $data = array(
            'shop_id'=>$shopid,
            'from_district'=> $addressTransaction['from_district_id'],
            'to_district'=> $addressTransaction['to_district_id']
        );
        $url = "https://online-gateway.ghn.vn/shiip/public-api/v2/shipping-order/available-services";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }
}

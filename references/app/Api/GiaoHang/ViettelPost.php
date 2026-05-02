<?php

namespace App\Api\GiaoHang;

use App\Models\AddressCityModel;
use App\Models\ViettelMapNationalCode;
use App\Models\ViettelPostCitiesModel;
use Psy\Readline\Hoa\Console;
use Ramsey\Uuid\Type\Integer;

class ViettelPost
{
    private string $token;
    private string $username, $password;
    public function __construct()
    {
        $this->username = env('VIETTELPOST_USERNAME');
        $this->password = env('VIETTELPOST_PASSWORD');
        $this->getToken();
    }
    public function getToken()
    {
        $ch = curl_init();
        $data = array(
            'USERNAME' => $this->username,
            'PASSWORD' => $this->password
        );
        $headers = array(
            'Content-Type: application/json'
        );
        $data = json_encode($data);
        $url = "https://partner.viettelpost.vn/v2/user/Login";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        if(isset($response['data']['token'])){
            $this->token = $response['data']['token'];
        }
    }

    public function getCityProvince($provinceld)
    {
        $ch = curl_init();
        $url = "https://partner.viettelpost.vn/v2/categories/listProvinceById?provinceId=";
        curl_setopt($ch, CURLOPT_URL, $url . $provinceld);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }
    public function getDistrictProvince($provinceld)
    {
        $ch = curl_init();
        $url = "https://partner.viettelpost.vn/v2/categories/listDistrict?provinceId=";
        curl_setopt($ch, CURLOPT_URL, $url . $provinceld);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }
    public function getPrice($orderdetail,$senderaddress,$receiveraddress)
    {
        $ch = curl_init();
        $data = array(
            'PRODUCT_WEIGHT' => $orderdetail['weight'],
            'ORDER_SERVICE' => $orderdetail['order_service'],
            'SENDER_PROVINCE' => $senderaddress['province'],
            'SENDER_DISTRICT' => $senderaddress['district'],
            'RECEIVER_PROVINCE' => $receiveraddress['province'],
            'RECEIVER_DISTRICT' => $receiveraddress['district'],
            'PRODUCT_TYPE' => "HH",
            'NATIONAL_TYPE' => 1,
        );
        $headers = array(
            'Content-Type: application/json'
        );
        $data = json_encode($data);
        $url = "https://partner.viettelpost.vn/v2/order/getPrice";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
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
        $url = "https://partner.viettelpost.vn/v2/user/listInventory";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }
    public function getPriceWithText($transaction)
    {
        $receiver_address =  $transaction->destination_city.","
        .$transaction->destination_dictrict.",".$transaction->destination_block;
        $ch = curl_init();
        $data = array(
            'PRODUCT_WEIGHT' => (int) $transaction->total_weight,
            'ORDER_SERVICE' => $transaction->order_service,
            'SENDER_ADDRESS' => $transaction->pick_store_adress,
            'RECEIVER_ADDRESS' => $receiver_address,
            'PRODUCT_TYPE' => "HH",
            'NATIONAL_TYPE' => 1,
        );
        $headers = array(
            'Content-Type: application/json'
        );
        $data = json_encode($data);
        $url = "https://partner.viettelpost.vn/v2/order/getPriceNlp";
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        $responseJson = curl_exec($ch);
        curl_close($ch);
        $response = json_decode($responseJson, 1);
        return $response;
    }
}

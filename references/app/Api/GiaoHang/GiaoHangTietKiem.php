<?php

namespace App\Api\GiaoHang;

class GiaoHangTietKiem
{
    function __construct(){

        // //sandbox
        // $this->token = "A88A0E1b2c47d98AC8876818009a46521dDDD56c";
        // $this->prodAPI = "https://services.ghtklab.com/";

        //production
        $this->token = "A88A0E1b2c47d98AC8876818009a46521dDDD56c";
        $this->prodAPI = "https://services.giaohangtietkiem.vn";



    }

    function testAPI(){
        $data = array(
            "pick_province" => "Hà Nội",
            "pick_district" => "Hai Bà Trưng",
            "province" => "Hà nội",
            "district" => "Cầu Giấy",
            "address" => "P.503 tòa nhà Auu Việt, số 1 Lê Đức Thọ",
            "weight" => 1000,
            "value" => 3000000,
            "transport" => "road",
            "deliver_option" => "none",
            "tags"  => [1]
        );
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->prodAPI."/services/shipment/fee?" . http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HTTPHEADER => array(
                "Token: ".$this->token,
            ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        print_r(json_decode($response));
    }

    function getPickAddresses(){
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->prodAPI."/services/shipment/list_pick_add",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HTTPHEADER => array(
                "Token: ".$this->token,
            ),
        ));

        $responseJson = curl_exec($curl);
        curl_close($curl);
        $response = json_decode($responseJson);
        if(isset($response->data))
            $pickAddresses = $response->data;

        return $pickAddresses;
    }
    function getSelectedPickAddress(){
        $pickAddresses = $this->getPickAddresses();
        $selectedPickAddress = $pickAddresses[0];
        return $selectedPickAddress;
    }

    function getDeliveryInfo($orderInfo, $destination){
        $selectedPickAddress = $this->getSelectedPickAddress();
        $data = array(
            // 'pick_address_id' => $selectedPickAddress->pick_address_id,
            "pick_province" => $selectedPickAddress->address,
            "pick_district" => $selectedPickAddress->address,
            "province" => $destination->city->name,
            "district" => $destination->dictrict->name,
            "address" => $destination->line_one,
            "weight" => $orderInfo->totalWeight,
            "value" => $orderInfo->totalAmount,
            "transport" => "road",
            "deliver_option" => "none",
            "tags"  => [1]
        );
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL =>  $this->prodAPI."/services/shipment/fee?" . http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HTTPHEADER => array(
                "Token: ".$this->token,
            ),
        ));

        $responseJson = curl_exec($curl);
        curl_close($curl);
        $response = json_decode($responseJson);

        $delivery = new \stdClass();
        if(isset($response->fee)){
            $delivery->fee = $response->fee;
            $delivery->pick = $selectedPickAddress;
        }

        return $delivery;
    }

    function getDeliveryInfoAdmin($transaction){
        $selectedPickAddress = $this->getSelectedPickAddress();
        $data = array(
            // 'pick_address_id' => $selectedPickAddress->pick_address_id,
            "pick_province" => $selectedPickAddress->address,
            "pick_district" => $selectedPickAddress->address,
            "province" => $transaction->destination_city,
            "district" => $transaction->destination_dictrict,
            "address" => $transaction->destination_line_one,
            "weight" => $transaction->total_weight,
            "value" => $transaction->total_amount,
            "transport" => "road",
            "deliver_option" => "none",
            "tags"  => [1]
        );
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL =>  $this->prodAPI."/services/shipment/fee?" . http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_HTTPHEADER => array(
                "Token: ".$this->token,
            ),
        ));

        $responseJson = curl_exec($curl);
        curl_close($curl);
        $response = json_decode($responseJson);

        $delivery = new \stdClass();
        if(isset($response->fee)){
            $delivery->fee = $response->fee;
            $delivery->pick = $selectedPickAddress;
        }

        return $delivery;
    }


}

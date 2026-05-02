<?php

namespace App\Api\Sendo;

use Illuminate\Support\Facades\Log;

abstract class SendoGeneral
{
    
    private $accessInfo = [];
    private $tokenExpireTime = null;

    private String $clientID;
    private String $clientSecret;

    public function __construct(){
        $this->clientID = env("SENDO_CLIENT");
        $this->clientSecret = env("SENDO_SECRET");
    }


    protected function getTokenAccess(){
        if($this->accessInfo && $this->tokenExpireTime){
            $isExpiredToken =$this->isExpiredToken();
            if(!$isExpiredToken){
                return $this->accessInfo['access_token'];
            }
        }

        $headers = array(
            "Content-Type: application/json",
        );
        $params = array(
            "shop_key" => $this->clientID,
            "secret_key" => $this->clientSecret,
        );

        $jsonParams = json_encode($params);
        $url = 'https://open.sendo.vn/login';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonParams);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        $this->setAccessInfo($result);
        $this->setTokenExpireTime();

        if(isset($this->accessInfo['result']['token'])){
            return $this->accessInfo['result']['token'];
        }
        else{
            return null;
        }

    }

    private function setAccessInfo($accessInfo){
        $this->accessInfo = json_decode($accessInfo, 1);
    }

    private function setTokenExpireTime(){
        $this->tokenExpireTime = time() + 86400/2 - 3600;
    }
    private function getTokenExpireTime(){
        return $this->tokenExpireTime;
    }

    private function isExpiredToken(){
        $currentTime = time();
        if($currentTime < $this->getTokenExpireTime()){
            return false;
        }
        return true;
    }
}

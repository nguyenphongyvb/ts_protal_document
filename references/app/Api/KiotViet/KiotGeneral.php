<?php

namespace App\Api\KiotViet;
abstract class KiotGeneral
{
    
    private $accessInfo = [];
    private $tokenExpireTime = null;

    private String $clientID;
    private String $clientSecret;
    private String $storeName;

    function __construct(){
        $this->clientID = env("KIOTVIET_CLIENT");
        $this->clientSecret = env("KIOTVIET_SECRET");
        $this->storeName = env("KIOTVIET_STORE_NAME");
    }

    protected function getStoreName(){
        return $this->storeName;
    }

    function getTokenAccess(){
        if($this->accessInfo && $this->tokenExpireTime){
            $isExpriedToken =$this->isExpriedToken();
            if(!$isExpriedToken){
                return $this->accessInfo['access_token'];
            }
        }

        $headers = array(
            "Content-Type: application/x-www-form-urlencoded",
        );
        $params = array(
            "scopes" => "PublicApi.Access", //Phạm vi truy cập (Public API)
            "grant_type" => "client_credentials", //Thông tin truy cập dạng
            "client_id" => $this->clientID, //Client Id
            "client_secret" => $this->clientSecret, //Client secret
        );
        $urlencodeParams = http_build_query($params);
        $url = 'https://id.kiotviet.vn/connect/token';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $urlencodeParams);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        $this->setTokenExpireTime();
        $this->setAccessInfo($result);

        if(isset($this->accessInfo['access_token'])){
            return $this->accessInfo['access_token'];
        }
        else{
            return null;
        }
    }

    private function setAccessInfo($accessInfo){
        $this->accessInfo = json_decode($accessInfo, 1);
    }

    private function setTokenExpireTime(){
        $this->tokenExpireTime = time() + 86400 - 3600;
    }
    private function getTokenExpireTime(){
        return $this->tokenExpireTime;
    }

    private function isExpriedToken(){
        $currentTime = time();
        if($currentTime < $this->getTokenExpireTime()){
            return false;
        }
        return true;
    }
}

<?php

namespace App\Api\Sendo;

use App\Api\Sendo\SendoGeneral;
class SendoCategory extends SendoGeneral
{
    private array $headers;
    const URL = "https://open.sendo.vn/api/partner/category/";

    public function __construct(){
        parent::__construct();
        $token = $this->getTokenAccess();
        $this->headers = array(
            "Authorization: Bearer ".$token
        );
    }

    public function getChildrenCategories($sendoId){
        $headers = $this->headers;

        $fullUrl = self::URL.$sendoId;

        $ch = curl_init($fullUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result,true);
    }

}

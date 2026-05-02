<?php

namespace App\Api\KiotViet;

use Illuminate\Support\Facades\Log;

use App\Api\KiotViet\KiotGeneral;
class KiotProductCategory extends KiotGeneral
{
    private array $headers;
    const URL = "https://public.kiotapi.com/categories";

    function __construct(){
        parent::__construct();
        $token = $this->getTokenAccess();
        $this->headers = array(
            "Retailer: ".$this->getStoreName(),
            "Authorization: Bearer ".$token
        );
    }

    function getItems($currentItem=0, $pageSize = 20){
        $headers = $this->headers;
        $params = array(
            "pageSize" => $pageSize,
            "currentItem" => $currentItem,
            "orderBy" => "categoryName",
            "orderDirection" => "Asc",
            "hierachicalData" => true,

        );
        $urlencodeParams = http_build_query($params);
        $fullUrl = self::URL.'?'.$urlencodeParams;

        $ch = curl_init($fullUrl);

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result,true);
    }
    function getModifiedItems($time, $currentItem=0, $pageSize = 20){
        $headers = $this->headers;
        $params = array(
            "lastModifiedFrom" => $time,
            "pageSize" => $pageSize,
            "currentItem" => $currentItem,
            "orderBy" => "categoryName",
            "orderDirection" => "Asc",
            "hierachicalData" => false,
            "includeRemoveIds" => true,

        );
        $urlencodeParams = http_build_query($params);
        $fullUrl = self::URL.'?'.$urlencodeParams;

        $ch = curl_init($fullUrl);

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result,true);
    }

    function getAllItems($startItem=0, $pageSize = 20){
        $round = 0;
        $currentItem = $startItem;

        $total = 0;
        do{
            $categoriesRound = $this->getItems($currentItem, $pageSize);
            if(!isset($allCategories)){
                $allCategories = $categoriesRound;
                $total = $allCategories['total'];
            }else{
                if(isset($categoriesRound['data'])){
                    $allCategories['data'] = array_merge($allCategories['data'], $categoriesRound['data']);
                    $total = $allCategories['total'];
                }
            }

            $round++;
            $currentItem = $startItem + $round*$pageSize;

        }while($total !== 0 && $currentItem < $total);
        return $allCategories;
    }
    function getAllModifedItem($time, $startItem=0, $pageSize = 20){
        $round = 0;
        $currentItem = $startItem;

        $total = 0;
        do{
            $categoriesRound = $this->getModifiedItems($time, $currentItem, $pageSize);
            if(!isset($allCategories)){
                $allCategories = $categoriesRound;
                if(!isset($allCategories['total'])){
                Log::channel("kiotviet_bug")->info("allCategories");
                Log::channel("kiotviet_bug")->info(print_r($allCategories,1));
                }
                $total = $allCategories['total'];
            }else{
                if(isset($categoriesRound['data'])){
                    $allCategories['data'] = array_merge($allCategories['data'], $categoriesRound['data']);
                    $total = $allCategories['total'];
                }
            }
            $round++;
            $currentItem = $startItem + $round*$pageSize;
            Log::channel('kiotviet')->info("getAllModifedItem Categories");
            Log::channel('kiotviet')->info(print_r($allCategories, 1));


        }while($total !== 0 && $currentItem < $total);
        return $allCategories;
    }
}

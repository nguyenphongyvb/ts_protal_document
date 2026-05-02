<?php

namespace App\Api\KiotViet;

use Illuminate\Support\Facades\Log;
use App\Api\KiotViet\KiotGeneral;

class KiotProduct extends KiotGeneral
{
    private array $headers;
    const URL = "https://public.kiotapi.com/products";

    function __construct()
    {
        parent::__construct();
        $token = $this->getTokenAccess();
        $this->headers = array(
            "Retailer: " . $this->getStoreName(),
            "Authorization: Bearer " . $token
        );
    }

    function getItems($currentItem = 0, $pageSize = 20)
    {
        $headers = $this->headers;
        $params = array(
            "orderBy" => "name",
            // "lastModifiedFrom" => "",
            "pageSize" => $pageSize,
            "currentItem" => $currentItem,
            "includeInventory" => true,
            "includePricebook" => true,
            "IncludeSerials" => false,
            "IncludeBatchExpires" => false,
            // "masterUnitId" => "",
            // "masterProductId" => "",
            // "categoryId" => "",
            "orderDirection" => "Asc",
            "includeRemoveIds" => false,
            // "productType" => 1,
            "includeMaterial" => false,
            // "includeWarranties" => false,

        );
        $urlencodeParams = http_build_query($params);
        $fullUrl = self::URL . '?' . $urlencodeParams;

        $ch = curl_init($fullUrl);

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result, true);
    }

    function getModifiedItems($time, $currentItem, $pageSize)
    {
        $headers = $this->headers;
        $params = array(
            "orderBy" => "name",
            "lastModifiedFrom" => $time,
            "pageSize" => $pageSize,
            "currentItem" => $currentItem,
            "includeInventory" => true,
            "includePricebook" => true,
            "IncludeSerials" => false,
            "IncludeBatchExpires" => false,
            // "masterUnitId" => "",
            // "masterProductId" => "",
            // "categoryId" => "",
            "orderDirection" => "Asc",
            "includeRemoveIds" => true,
            // "productType" => 1,
            "includeMaterial" => false,
            // "includeWarranties" => false,

        );
        $urlencodeParams = http_build_query($params);
        $fullUrl = self::URL . '?' . $urlencodeParams;

        $ch = curl_init($fullUrl);

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);
        // Log::channel('kiotviet')->info("get modified products");
        // Log::channel('kiotviet')->info(print_r(json_decode($result , 1), 1));
        return json_decode($result, true);
    }

    function getItemFromID($id)
    {
        $headers = $this->headers;
        $fullUrl = self::URL . '/' . $id;

        $ch = curl_init($fullUrl);

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result, true);
    }
    function getItemFromSku($sku)
    {
        $headers = $this->headers;
        $fullUrl = self::URL . '/code/' . $sku;

        $ch = curl_init($fullUrl);

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result, true);
    }
    function getAllItems($startItem = 0, $pageSize = 20)
    {
        $round = 0;
        $currentItem = $startItem;

        $total = 0;
        do {
            $productsRound = $this->getItems($currentItem, $pageSize);
            if (!isset($allProducts)) {
                $allProducts = $productsRound;
                $total = $allProducts['total'];
            } else {
                if (isset($productsRound['data'])) {
                    $allProducts['data'] = array_merge($allProducts['data'], $productsRound['data']);
                    $total = $allProducts['total'];
                }
            }
            $round++;
            $currentItem = $startItem + $round * $pageSize;
        } while ($total !== 0 && $currentItem < $total);
        return $allProducts;
    }

    function getAllModifiedItems($time, $startItem = 0, $pageSize = 20)
    {
        $round = 0;
        $currentItem = $startItem;

        $total = 0;
        do {
            $productsRound = $this->getModifiedItems($time, $currentItem, $pageSize);
            if (!isset($allProducts)) {
                $allProducts = $productsRound;
                if (!isset($allProducts['total'])) {
                    Log::channel("kiotviet_bug")->info("getAllModifiedItems");
                    Log::channel("kiotviet_bug")->info(print_r($allProducts, 1));
                }
                $total = $allProducts['total'];
            } else {
                if (isset($productsRound['data'])) {
                    $allProducts['data'] = array_merge($allProducts['data'], $productsRound['data']);
                    $total = $allProducts['total'];
                }
            }
            $round++;
            $currentItem = $startItem + $round * $pageSize;
        } while ($total !== 0 && $currentItem < $total);
        return $allProducts;
    }

    public function updateItem($idKiotViet, $data)
    {
        $headers = $this->headers;
        $headers[] = "Content-Type:application/json";
        $fullUrl = self::URL . '/' . $idKiotViet;

        $itemInfo = [];
        if (isset($data['images'])) {
            $itemInfo['images'] = $data['images'];
        }
        if (isset($data['description'])) {
            $itemInfo['description'] = $data['description'];
        }

        $jsonItemInfo = json_encode($itemInfo);

        $ch = curl_init($fullUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonItemInfo);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);

        $result_arr = json_decode($result, true);
        if (isset($result_arr['responseStatus'])) {
            Log::channel("kiotviet_bug")->info("push product updateItem failed");
            Log::channel("kiotviet_bug")->info(print_r($result_arr, 1));
        }

        return $result_arr;
    }

    public function insertItem($data)
    {
        $headers = $this->headers;
        $headers[] = "Content-Type:application/json";
        $fullUrl = self::URL;

        $itemInfo = [
            'name' => "Test Product 02",
            'code' => "TestProduct02",
            'barCode' => "TestBarCodePro02",
            'categoryId' => 154709,
            'allowsSale' => false,
            'hasVariants' => false,
            'unit' => "testUnit",
            'inventories' => [],
            'images' => []
        ];

        $jsonItemInfo = json_encode($itemInfo);

        $ch = curl_init($fullUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonItemInfo);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result, true);
    }
}

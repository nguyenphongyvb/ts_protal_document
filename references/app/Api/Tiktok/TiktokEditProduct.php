<?php

namespace App\Api\Tiktok;

class TiktokEditProduct extends TikTokGeneral
{
    private string $app_key;
    private string $app_secret;
    private string $access_token;
    private string $timestamp;
    private string $shopCipher;
    private string $API_URL;
    const API_URI = '/product/202309/products';
    public function __construct($productinfo)
    {
        parent::__construct();
        $this->app_key = env('TIKTOK_APP_KEY');
        $this->app_secret = env('TIKTOK_APP_SECRET');
        $this->shopCipher = env('TIKTOK_SHOP_CIPHER');
        $this->access_token = $this->accessToken();
        $this->timestamp = time();
        $this->API_URL = 'https://open-api.tiktokglobalshop.com/product/202309/products/' . $productinfo->productId;
    }
    public function tiktokEditProduct($product)
    {
        $headers = [
            "Content-Type: application/json",
            "x-tts-access-token: $this->access_token"
        ];
        $queryParams = [
            "app_key" => $this->app_key,
            "shop_cipher" => $this->shopCipher,
            "sign" => null,
            "timestamp" => $this->timestamp
        ];
        $signStringSort = 'app_key' . $this->app_key . 'shop_cipher' . $this->shopCipher . 'timestamp' . $this->timestamp;
        $signStringSort = $this->app_secret . self::API_URI . $signStringSort . $product . $this->app_secret;
        $sign = $this->generateSHA256($signStringSort, $this->app_secret);

        $queryParams['sign'] = $sign;
        $queryString = http_build_query($queryParams);

        $urlQuery = $this->API_URL . '?' . $queryString;

        $ch = curl_init($urlQuery);

        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $product);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        return $response;
    }
    function generateSHA256($input, $secret)
    {
        $hash = hash_hmac('sha256', $input, $secret, true);
        return bin2hex($hash);
    }
}

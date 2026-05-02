<?php

namespace App\Api\Tiktok;

use CURLFile;

class TiktokUploadProductImage extends TikTokGeneral
{
    const API_URL = 'https://open-api.tiktokglobalshop.com/product/202309/images/upload';
    const API_URI = '/product/202309/images/upload';
    private string $app_key;
    private string $app_secret;
    private string $access_token;
    private string $timestamp;
    public function __construct()
    {
        parent::__construct();
        $this->app_key = env('TIKTOK_APP_KEY');
        $this->app_secret = env('TIKTOK_APP_SECRET');
        $this->access_token = $this->accessToken();
        $this->timestamp = time();
    }

    public function uploadImage(string $imageFilePath)
    {
        $ch = curl_init(self::API_URL);
        $headers = array(
            "x-tts-access-token: $this->access_token",
            "Content-Type: multipart/form-data"
        );
        $queryParams = [
            'app_key' => $this->app_key,
            'timestamp' => $this->timestamp
        ];

        $sign = $this->generateSign(self::API_URI, $queryParams, $this->app_secret);
        $queryParams['sign'] = $sign;
        $urlWithQuery = self::API_URL . '?' . http_build_query($queryParams);
        $postFields = [
            'data' => new CURLFile($imageFilePath),
            'use_case' => 'MAIN_IMAGE'
        ];
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $urlWithQuery);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }
    public function generateSign($uriPath, $queryParams, $app_secret, $body = null)
    {
        $excludeKeys = ["access_token", "sign"];
        $filteredParams = array_filter($queryParams, function ($key) use ($excludeKeys) {
            return !in_array($key, $excludeKeys);
        }, ARRAY_FILTER_USE_KEY);
        ksort($filteredParams);

        $paramString = '';
        foreach ($filteredParams as $key => $value) {
            $paramString .= $key . $value;
        }
        $signString = $uriPath . $paramString;
        $signString = $app_secret . $signString . $app_secret;
        return hash_hmac('sha256', $signString, $app_secret);
    }
}

<?php

namespace App\Api\Tiktok;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TikTokGeneral
{
    const API_URL = 'https://auth.tiktok-shops.com/api/v2/token/refresh';
    const CACHE_KEY = 'tiktok_access_token';
    private $grandtype = "refresh_token";

    private String $appKey;
    private String $appSecret;
    private String $refreshToken;

    function __construct()
    {
        $this->appKey = env("TIKTOK_APP_KEY");
        $this->appSecret = env("TIKTOK_APP_SECRET");
        $this->refreshToken = env("TIKTOK_APP_REFRESH_TOKEN");
    }

    protected function getRefreshToken()
    {
        return $this->refreshToken;
    }
    function refreshTokenAccess()
    {
        $headers = array(
            "content-type: application/x-www-form-urlencoded",
        );
        $queryParams = array(
            "app_key" => $this->appKey,
            "app_secret" => $this->appSecret,
            "refresh_token" => $this->getRefreshToken(),
            "grant_type" => $this->grandtype,
        );
        $urlWithQuery = self::API_URL . '?' . http_build_query($queryParams);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $urlWithQuery);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            Log::channel("tiktok_flow_data")->error('cURL error: ' . curl_error($ch));
        } else {
            Log::channel("tiktok_flow_data")->info($response);
        }

        curl_close($ch);
        return $response;
    }

    public function accessToken()
    {
        return $this->getAccessToken();
    }

    function getAccessToken()
    {
        if (Cache::has(self::CACHE_KEY)) {
            return Cache::get(self::CACHE_KEY);
        }
        $newTokenData = $this->refreshTokenAccess();
        $newTokenData = json_decode($newTokenData, true);
        $accessToken = $newTokenData['data']['access_token'];
        $expiresIn = $newTokenData['data']['access_token_expire_in'];
        $this->storeAccessToken($accessToken, $expiresIn);
        return $accessToken;
    }
    function storeAccessToken($accessToken, $expiresIn)
    {
        $ttl = $expiresIn - 60;
        Cache::put(self::CACHE_KEY, $accessToken, $ttl);
    }
}

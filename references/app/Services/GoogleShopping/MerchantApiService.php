<?php

namespace App\Services\GoogleShopping;

use Illuminate\Support\Facades\Http;
use Google\Client;

class MerchantApiService
{
    public function getAccessToken()
    {
        $client = new Client();

        $client->setAuthConfig(
            config('services.google.merchant.service_credentials')
        );

        $client->setScopes([
            'https://www.googleapis.com/auth/content'
        ]);

        $token = $client->fetchAccessTokenWithAssertion();
        $accessToken = $token['access_token'];

        return $accessToken;
    }

    public function getMerchantShopId(): string
    {
        return config('services.google.merchant.merchant_shop_id');
    }
    public function getMerchantBusinessId(): string
    {
        return config('services.google.merchant.merchant_business_id');
    }
    public function getMerchantDatasourceName(): string
    {
        return config('services.google.merchant.merchant_datasource_name');
    }

    public function getDeveloperEmail(): string
    {
        return config('services.google.merchant.developer_email');
    }

    public function registerGcp()
    {
        $accessToken = $this->getAccessToken();
        $url = "https://merchantapi.googleapis.com/accounts/v1/accounts/{$this->getMerchantBusinessId()}/developerRegistration:registerGcp";

        $response = Http::withToken($accessToken)
            ->timeout(10)
            ->acceptJson()
            ->post($url, [
                "developerEmail" => $this->getDeveloperEmail()
            ]);
        return $response->json();
    }

    public function createDataSources()
    {
        $accessToken = $this->getAccessToken();
        $url = "https://merchantapi.googleapis.com/datasources/v1/accounts/{$this->getMerchantShopId()}/dataSources";

        $response = Http::withToken($accessToken)
            ->timeout(10)
            ->acceptJson()
            ->post($url, [
                "primaryProductDataSource" => [
                    "contentLanguage" => "vi",
                    "countries" => [
                        "VN"
                    ],
                    "feedLabel" => "VN",

                ],
                "name" => "primary-data-source",
                "displayName" => "Primary Products Data Source",

            ]);
        return $response->json();
    }
}

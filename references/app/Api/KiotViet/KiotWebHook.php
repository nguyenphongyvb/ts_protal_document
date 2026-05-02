<?php

namespace App\Api\KiotViet;

use Illuminate\Support\Facades\Log;

use App\Api\KiotViet\KiotGeneral;

class KiotWebHook extends KiotGeneral
{
    private array $headers;
    const URL = "https://public.kiotapi.com/webhooks";

    function __construct()
    {
        parent::__construct();
        $token = $this->getTokenAccess();
        $this->headers = array(
            "Retailer: " . $this->getStoreName(),
            "Authorization: Bearer " . $token
        );
    }


    public function registerWebhook(string $type)
    {
        $itemInfo =
            ['Webhook' => [
                'Type' => $type,
                'Url' => 'https://tuyetson.vn/api/kiotviet/branch/delete',
                'IsActive' => true,
                'Description' => "branch delete",
            ]];


        $fullUrl = self::URL;
        $headers = $this->headers;
        $headers[] = "Content-Type: application/json";

        $jsonItemInfo = json_encode($itemInfo);

        $ch = curl_init($fullUrl);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonItemInfo);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $result = curl_exec($ch);
        curl_close($ch);
        Log::channel('webhook_kiot')->info("KIOTVIET_PRICEBOOK_UPDATE");
        Log::channel('webhook_kiot')->info($result);

        return json_decode($result, true);
    }

    public function getItems()
    {
        $headers = $this->headers;
        $fullUrl = self::URL;

        $ch = curl_init($fullUrl);

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return json_decode($result, true);
    }
}

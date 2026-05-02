<?php
namespace App\Services\Tiktok;

class PushProductToTiktok
{
    public function buildDataPushProduct($products)
    {

    }
    private function pushOnQueue($products){
        PushProductToTiktokJob::dispatch($products, $this)
        ->delay(now()->addSeconds(5));
    }

    public function pushBuiltProductToSendo($products){
        return $this->sendoProduct->pushProductToSendo($products);
    }
}

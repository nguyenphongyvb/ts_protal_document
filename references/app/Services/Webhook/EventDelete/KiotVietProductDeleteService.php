<?php

namespace App\Services\Webhook\EventDelete;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use Illuminate\Support\Facades\Validator;
use App\Services\KiotViet\KiotVietSyncProductService;

class KiotVietProductDeleteService implements KiotVietEventWebHookServiceConstract
{
    protected $data = [];
    const eventName = "product.delete";
    public function setPayLoad(string $Json): self
    {
        $json = json_decode($Json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException('Payload is not valid JSON');
        }
        $this->data = $json['Notifications'][0]['Data'] ?? [];
        return $this;
    }
    public function validate(): self
    {
        $dataValids = $this->getDataValidates();
        $validator = Validator::make($this->data, $dataValids[self::eventName]);
        if ($validator->fails()) {
            throw new \InvalidArgumentException(
                "Invalid data: " . $validator->errors()->first()
            );
        }
        return $this;
    }
    public function handle(): void
    {
        $productId = $this->data[0];
        $productKiotClass = new KiotVietSyncProductService();
        $productKiotClass->removeProduct($productId);
    }
    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
}

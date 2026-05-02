<?php

namespace App\Services\Webhook\EventUpdate;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use Illuminate\Support\Facades\Validator;
use App\Services\KiotViet\KiotVietStockService;


class KiotVietStockUpdateService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "stock.update";

    public function setPayLoad(string $Json): self
    {
        $json = json_decode($Json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException('Payload is not valid JSON');
        }
        $this->data = $json['Notifications'][0]['Data'][0] ?? [];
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
        $inventory = $this->mappingSyncData($this->data);
        $kiotVietStockService = new KiotVietStockService();
        $kiotVietStockService->saveNewStock($inventory);
    }
    
    private function mappingSyncData($data) {
        return [
            'productId' => $data['ProductId'],
            'branchId' => $data['BranchId'],
            'branchName' => $data['BranchName'],
            'cost' => $data['Cost'],
            'onHand' => $data['OnHand'],
            'reserved' => $data['Reserved'],
            'actualReserved' => $data['ActualReserved'] ?? 0,
            'minQuantity' => $data['MinQuantity'],
            'maxQuantity' => $data['MaxQuantity'],
            'isActive' => $data['isActive'],
            'onOrder' => $data['onOrder'] ?? 0
        ];
    }

    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
}

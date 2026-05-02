<?php

namespace App\Services\Webhook\EventUpdate;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use Illuminate\Support\Facades\Validator;
use app\Services\KiotViet\KiotVietSyncCategoryService;

class KiotVietCategoryUpdateService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "category.update";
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
        $kiotVietSyncCategoryService = new KiotVietSyncCategoryService();
        $kiotVietSyncCategoryService->syncModifiedCategories();
    }
    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
}

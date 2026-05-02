<?php

namespace App\Services\Webhook\EventDelete;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use Illuminate\Support\Facades\Validator;
use app\Services\KiotViet\KiotVietSyncCategoryService;

class KiotVietCategoryDeleteService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "category.delete";
    public function setPayLoad(string $Json): self
    {
        $this->data = json_decode($Json);
        return $this;
    }
    public function validate(): void
    {
        $dataValids = $this->getDataValidates();
        $validator = Validator::make($this->data, $dataValids[self::eventName]);
        if ($validator->fails()) {
            throw new \InvalidArgumentException(
                "Invalid data: " . $validator->errors()->first()
            );
        }
    }
    public function handle(): void
    {
        $kiotVietSyncCategoryService = new KiotVietSyncCategoryService();
        $kiotVietSyncCategoryService->syncModifiedCategories();
    }
    function getDataValidates(){
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
}

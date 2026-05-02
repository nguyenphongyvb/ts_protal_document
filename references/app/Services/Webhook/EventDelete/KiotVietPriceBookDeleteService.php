<?php

namespace App\Services\Webhook\EventDelete;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use Illuminate\Support\Facades\Validator;
use App\Models\PriceBookModel;
use App\Models\ProductPriceEditModel;
use Illuminate\Support\Facades\DB;

class KiotVietPriceBookDeleteService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "pricebook.delete";
    public function setPayLoad(string $Json): self
    {
        $this->data = $json['Notifications'][0]['Data'] ?? [];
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
        $priceBookId = $this->data[0];

        DB::transaction(function () use ($priceBookId) {
            ProductPriceEditModel::where([
                'id_kiotviet_book' => $priceBookId
            ])->delete();
            PriceBookModel::where([
                'id_kiotviet_book' => $priceBookId
            ])->delete();
        });
    }
    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
}

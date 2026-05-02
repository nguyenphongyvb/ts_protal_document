<?php

namespace App\Services\Webhook\EventDelete;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use App\Models\ProductPriceModel;
use Illuminate\Support\Facades\Validator;

class KiotVietPriceBookDetailDeleteService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "pricebookdetail.delete";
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
        $this->delete();
    }
    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
    // tạo mới

    protected function delete()
    {
        foreach ($this->data["ProductIds"] as $data) {
            $priceBookProduct = ProductPriceModel::where('id_kiotviet_product',$data)->where('id_kiotviet_book',$this->data["PricebookId"])->first();
            $priceBookProduct->update_kiotviet = 'outofdate';
            $priceBookProduct->save();
        }
    }
    // chỉnh sửa cái đã có

}

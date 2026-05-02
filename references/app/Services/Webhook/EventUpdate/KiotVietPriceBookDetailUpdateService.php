<?php

namespace App\Services\Webhook\EventUpdate;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use App\Models\ProductPriceModel;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class KiotVietPriceBookDetailUpdateService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "pricebookdetail.update";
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
            throw ValidationException::withMessages($validator->errors()->toArray());
        }
        return $this;
    }
    public function handle(): void
    {
        // $priceBookId = (int) $this->data['PriceBookId'];
        // $priceBookId = ($priceBookId !== 0) ? $priceBookId : 1000000;
        // $this->data["PriceBookId"] = $priceBookId;
        
        // $ProductId = $this->data['ProductId'];
        // $method = $this->checkCase($priceBookId, $ProductId) === 'create' ? 'createNew' : 'modify';
        // $this->{$method}($this->data);
    }
    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
    protected function createNew($data)
    {
        $productPrice = new ProductPriceModel();
        $productPrice->id_kiotviet_book = $data["PriceBookId"];
        $productPrice->id_kiotviet_product = $data["ProductId"];
        $productPrice->book_description = $data["PriceBookId"];
        $productPrice->price = $data["Price"];
        $productPrice->status = 1;
        $productPrice->update_kiotviet = "new";
        $productPrice->save();
    }
    protected function modify($data)
    {
        $productPrice = ProductPriceModel::where('id_kiotviet_book', $data["PriceBookId"])->where('id_kiotviet_product', $data["ProductId"])->first();
        $productPrice->price = $data["Price"];
        $productPrice->status = 1;
        $productPrice->update_kiotviet = "update";
        $productPrice->save();
    }
    private function checkCase($PriceBookId, $ProductId)
    {
        return ProductPriceModel::where('id_kiotviet_book', $PriceBookId)->where('id_kiotviet_product', $ProductId)->exists() ? 'update' : 'create';
    }
}

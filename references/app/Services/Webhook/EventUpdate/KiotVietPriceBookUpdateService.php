<?php

namespace App\Services\Webhook\EventUpdate;

use App\Contracts\KiotViet\KiotVietEventWebHookServiceConstract;
use App\Models\PriceBookModel;
use App\Models\ProductModel;
use App\Models\ProductPriceEditModel;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class KiotVietPriceBookUpdateService implements KiotVietEventWebHookServiceConstract
{
    protected array $data = [];
    const eventName = "pricebook.update";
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
        $id = $this->data['Id'];
        $method = $this->checkCase($id) === 'create' ? 'createNew' : 'modify';
        $this->{$method}($this->data);
    }
    function getDataValidates()
    {
        return require app_path('Rules/Webhook/KiotIncomingWebhookValidation.php');
    }
    // tạo mới

    protected function createNew($datas)
    {
        $priceBook = new PriceBookModel();
        $priceBook->id_kiotviet_book = $datas['Id'];
        $priceBook->book_description = $datas['Name'];
        $priceBook->no = 9999;
        $priceBook->save();

        $products = ProductModel::select('id_kiotviet')
            ->where('update_kiotviet', '!=', 'outofdate')
            ->get();
        $data = [];
        foreach ($products as $product) {
            $data[] = [
                'id_kiotviet_product' => $product->id_kiotviet,
                'id_kiotviet_book' => $priceBook->id_kiotviet_book,
                'update_price' => 0,
                'price_type' => 1,
                'price_value' => 0,
                'price_unit' => null,
                'update_kiotviet' => 'new',
                'kiotviet_sync_status' => 'update',
                'created_at' => $product->created_at
            ];
        }
        foreach (array_chunk($data, 1000) as $chunk) {
            ProductPriceEditModel::insert($chunk);
        }

        return $priceBook;
    }
    // chỉnh sửa cái đã có

    protected function modify($datas)
    {
        $priceBook = PriceBookModel::where('id_kiotviet_book', $datas['Id']);
        $priceBook = $priceBook->first();
        $priceBook->book_description = $datas['Name'];
        $priceBook->save();
        return $priceBook;
    }
    private function checkCase($id)
    {
        return PriceBookModel::where('id_kiotviet_book', $id)->exists() ? 'update' : 'create';
    }
}

<?php

namespace App\Services\KiotViet;

use App\Api\KiotViet\KiotPriceBook;
use App\Contracts\KiotViet\KiotVietSyncProductPriceCustomServiceConstract;
use App\Models\ProductPriceEditModel;
use Illuminate\Support\Facades\Log;


class KiotVietSyncProductPriceCustomService implements KiotVietSyncProductPriceCustomServiceConstract
{
    protected $kiotSyncPrice;
    public function __construct()
    {
        $this->kiotSyncPrice = new KiotPriceBook();
    }
    public function saveProductPriceCustom($idKiotvietProduct, $customPriceData, $existSavedCustomCost = false)
    {
        if (!$existSavedCustomCost) {
            ProductPriceEditModel::with(['priceBook'])
                ->where('id_kiotviet_product', $idKiotvietProduct)
                ->update([
                    'update_price' => $customPriceData['kiot_update_price']
                ]);
        }

        $customPrice = ProductPriceEditModel::with(['priceBook'])
            ->where('id_kiotviet_product', $idKiotvietProduct)
            ->where('id_kiotviet_book', $customPriceData['id_kiotviet_book'])
            ->first();
        if ($customPrice && $customPrice->priceBook->status > 0) {
            $customPrice->price_type = $customPriceData['price_type'];
            $customPrice->price_value = $customPriceData['price_value'];
            $customPrice->price_unit = $customPriceData['price_unit'];
            $customPrice->update_price = $customPriceData['kiot_update_price'];
            $customPrice->kiotviet_sync_status = 'update';
            $customPrice->save();
        }

        return $customPrice;
    }

    //Nơi nào gọi hàm này nhớ kiểm tra tiền lời phải lớn hơn 0 mới cho đồng bộ
    public function pushProductPriceCustom($idKiotvietProduct, $customPriceData)
    {
        $customPrice = ProductPriceEditModel::with(['priceBook'])
            ->where('id_kiotviet_product', $idKiotvietProduct)
            ->where('id_kiotviet_book', $customPriceData['id_kiotviet_book'])
            ->first();
        //Nơi nào gọi hàm này nhớ kiểm tra tiền lời phải lớn hơn 0 mới cho đồng bộ
        $checkAnotherPrice = false;
        if ($customPrice && $customPrice->priceBook->status > 0) {
            $priceBookIdKiotViet = $customPrice->id_kiotviet_book;
            if ($priceBookIdKiotViet == "1000000") {
                $checkAnotherPrice = $this->updateBasePrice($idKiotvietProduct, $customPriceData['price_unit']);
            } else {
                $dataPriceUpdateKiotViet =
                    [
                        "pricebookId" => $priceBookIdKiotViet,
                        "productId" => $idKiotvietProduct,
                        "price" =>  $customPriceData['price_unit']
                    ];
                $checkAnotherPrice = $this->updatePrice($dataPriceUpdateKiotViet);
            }
        }

        return $checkAnotherPrice;
    }

    private function updatePrice(array $dataPriceUpdateKiotViet)
    {
        $result =  $this->kiotSyncPrice->updateItem($dataPriceUpdateKiotViet);
        $response = true;
        if (isset($result->responseStatus)) {
            Log::channel('sync_product_price_custom')->info(json_encode($result));
            $response = false;
        }

        return $response;
    }

    private function updateBasePrice($idKiotViet, $basePrice)
    {
        $result = $this->kiotSyncPrice->updateBasePrice($idKiotViet, $basePrice);
        $response = true;
        if (isset($result->responseStatus)) {
            Log::channel('sync_product_price_custom')->info(json_encode($result));
            $response = false;
        }
        return $response;
    }
}

<?php

namespace App\Services\PriceCustom;

use Illuminate\Support\Facades\Log;


use App\Models\ProductModel;
use App\Models\ProductPriceEditModel;
use App\Models\PriceBookModel;
use App\Jobs\PriceCusTom\FillDataToPriceCusTomEditJob;

class FillDataToCusTomePriceTable
{
    //hàm thêm job
    public function addJobToFillAllDataToTablePriceBookProduct()
    {
        ProductModel::doesntHave('editCustomPrices')
            ->select('code_kiotviet', 'id_kiotviet')
            ->where('update_kiotviet', '!=', 'outofdate')
            ->chunk(50, function ($rows) {
                $dataFills = [];
                foreach ($rows as $row) {
                    $productData = new \stdClass();
                    $productData->id_kiotviet = $row->id_kiotviet;
                    $dataFills[] = $productData;
                    Log::channel('data_job_log')->info($row->code_kiotviet);
                }
                FillDataToPriceCusTomEditJob::dispatch($dataFills);
            });
    }
    public function fill1RowDataToTablePriceBookProduct($productData)
    {
        $priceBooks = PriceBookModel::get();
        //lấy thông tin 7 bảng
        foreach ($priceBooks as $priceBook) {
            // tạo mới productprice
            $productPrice = new ProductPriceEditModel();
            $productPrice->id_kiotviet_product = $productData->id_kiotviet;
            $productPrice->update_price = 0.0;
            $productPrice->id_kiotviet_book = $priceBook->id_kiotviet_book;
            $productPrice->price_type = 1;
            $productPrice->price_value = 0.0;
            $productPrice->price_unit = 0.0;
            $productPrice->update_kiotviet = 'new';
            $productPrice->kiotviet_sync_status = 'update';
            $productPrice->save();
            Log::channel('data_fill_custom_price')->info($productPrice->sku . " " . $productPrice->id_kiotviet_boo);
        }
    }
}

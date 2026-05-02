<?php

namespace App\Services\KiotViet;

use App\Api\KiotViet\KiotPriceBookManages;
use App\Models\PriceBookModel;

class KiotVietgetPriceBookService
{
    private function mapDataPriceBook()
    {
        $KiotPriceBookManagers = new KiotPriceBookManages();
        $data = $KiotPriceBookManagers->getListPriceBook();
        $dataDecode = json_decode($data);
        $datalistIdAndName = [];
        $dataDefaultPrice = [
            (object)[
                'id' => 1000000,
                'name' => "chung"
            ],
        ];

        foreach ($dataDecode->data as $data) {
            $priceBook = new \stdClass();
            $priceBook->id = $data->id;
            $priceBook->name = $data->name;
            $datalistIdAndName[] = $priceBook;
        }
        $arrayMerge = array_merge($dataDefaultPrice, $datalistIdAndName);
        return $arrayMerge;
    }
    public function fillDataToPriceBookTable()
    {
        $dataApis = $this->mapDataPriceBook();
        foreach ($dataApis as $data) {
            $productPriceBookModel = new PriceBookModel();
            $productPriceBookModel->id_kiotviet_book = $data->id;
            $productPriceBookModel->book_description = $data->name;
            $productPriceBookModel->no = 0;
            $productPriceBookModel->save();
        }
    }
}

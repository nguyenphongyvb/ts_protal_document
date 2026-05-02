<?php

namespace App\Services\Tiktok;

use App\Jobs\Tiktok\PushImageProductToTikTokJob;
use App\Models\ProductImageModel;
use App\Models\ProductModel;

class PushImageToTiktokService
{

    public function buildDataPushImage($products)
    {
        $data = [];
        foreach ($products as $product) {
            $data[] = [
                'id' => $product,
                'images' => ProductImageModel::where('id_kiotviet_product', $product)->pluck('image')
            ];
        }
        return $data;
    }
    public function getAllProductImages()
    {
        $products = ProductModel::pluck('id_kiotviet');
        $productsImages = $this->buildDataPushImage($products);
        return $productsImages;
    }
    public function uploadImage()
    {
        $products = $this->getAllProductImages();
        foreach (array_chunk($products, 100) as $chunkedProducts) {
            PushImageProductToTikTokJob::dispatch($chunkedProducts);
        }
    }
}

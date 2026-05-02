<?php

namespace App\Services\Tiktok;

use App\Models\ProductImageModel;
use App\Models\ProductModel;
use Illuminate\Support\Facades\Log;

class ValidateProductInfomation
{
    protected $pushImageService;
    public function __construct()
    {
        $this->pushImageService = new PushImageTiktokService();
    }
    public function checkAllInfo($product)
    {
        $checkLv3Id = $this->checkPrioductLv3Sync($product['category_id']);
        if ($checkLv3Id) {
            $p = $product;
            $checkDescription = $this->checkDescription($p['description']);
            $checkPrice = $this->checkPrice($p);
            $checkImages = $this->checkImages($p['main_images']);
            $checkWeight = $this->checkPackageWeight($p['package_weight']);
            $checkTitle = $this->checkNumberCharacterTitle($p['title']);
            if ($checkDescription && $checkPrice && $checkImages && $checkWeight && $checkTitle) {
                Log::channel('tiktok')->info($p['title'] . 'đạt chuẩn push tiktok');
                return true;
            }
            if (!$checkImages) {
                $this->updateImageDataProductImage($product['skus'][0]['seller_sku']);
            }
        }

        Log::channel('tiktok')->info($product['title'] . 'thiếu danh mục cấp 3');
        return false;
    }
    public function checkPrioductLv3Sync($categoryId)
    {
        if ($categoryId) {
            return true;
        }
        return false;
    }
    public function checkNumberCharacterTitle($title)
    {
        $lengtOfTitle = strlen($title);
        if ($lengtOfTitle < 25 || 225 < $lengtOfTitle) {
            return false;
        }
        return true;
    }
    public function checkPrice($product)
    {
        if ($product['skus'][0]['price']['amount']) {
            return true;
        }
        return false;
    }
    public function checkDescription($description)
    {
        if ($description && $description != '') {
            return true;
        }
        return false;
    }
    public function checkPackageWeight($weightValue)
    {
        if ($weightValue) {
            return true;
        }
        return false;
    }
    public function checkImages($images)
    {
        if ($images != []) {
            return true;
        }
        return false;
    }
    public function updateImageDataProductImage($sku)
    {
        $product = ProductModel::where('code_kiotviet', $sku)->first();
        if (isset($product)) {
            $product_image = ProductImageModel::where('id_kiotviet_product', $product->id_kiotviet)->get();
            if ($product_image) {
                $this->pushImageService->uploadImage($product->id_kiotviet);
                Log::channel('tiktok')->info($product['title'] . 'tiến hành cập nhật hình');
            }
        }
    }
}

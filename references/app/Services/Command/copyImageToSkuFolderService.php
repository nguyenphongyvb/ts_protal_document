<?php

namespace App\Services\Command;

use App\Models\ProductImageModel;
use App\Models\ProductModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class copyImageToSkuFolderService
{
    public function copy1folder($sku)
    {
        $product = ProductModel::select('id_kiotviet')->where('update_kiotviet', '!=', 'outofdate')->where('code_kiotviet', $sku)->first();
        $productImages = ProductImageModel::select('image')->where('id_kiotviet_product', $product->id_kiotviet)->get();
        $this->findImgExistForSku($sku, $productImages);
        Log::info($sku);
        Log::info($productImages);
    }
    function findImgExistForSku($sku, $images)
    {
        foreach ($images as $img) {
            $linkImg = basename($img->image);
            if (Storage::disk('public')->exists('kiotviet/' . $linkImg)) {
                $skuFolder = 'sanpham/' . $sku;

                if (!Storage::disk('public')->exists($skuFolder)) {
                    Storage::disk('public')->makeDirectory($skuFolder);
                }

                $fileName = basename($linkImg);
                $sourcePath = 'kiotviet/' . $linkImg;
                $destPath   = $skuFolder . '/' . $fileName;

                $counter = 1;
                while (Storage::disk('public')->exists($destPath)) {
                    $name = pathinfo($fileName, PATHINFO_FILENAME);
                    $ext  = pathinfo($fileName, PATHINFO_EXTENSION);
                    $newFileName = $name . '(' . $counter . ').' . $ext;
                    $destPath = $skuFolder . '/' . $newFileName;
                    $counter++;
                }
                $fileContent = Storage::disk('public')->get($sourcePath);
                Storage::disk('public')->put($destPath, $fileContent);
            }
        }
    }
    public function jobToCopyFolder() {}
    public function handlejob50sku($skus)
    {
        foreach ($skus as $sku) {
            $this->copy1folder($sku);
        }
    }
}

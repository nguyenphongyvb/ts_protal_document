<?php

namespace App\Services\KiotViet;

use App\Jobs\KiotViet\PushProductToKiot;

use Illuminate\Support\Facades\Log;
use App\Models\ProductImageModel;
use App\Models\ProductModel;

use Illuminate\Support\Facades\Storage;
use App\Services\KiotViet\SlugTrait;
use App\Services\KiotViet\ConfigTrait;

use App\Contracts\KiotViet\KiotVietImageServiceConstract;
use Image;

class KiotVietImageService implements KiotVietImageServiceConstract
{
    use SlugTrait;
    use ConfigTrait;

    const DIRNAME = "kiotviet";

    public function downloadImage($externalImageUrl, $fullImageName)
    {
        try {
            $fullFileName = $fullImageName;

            $imageContent = @file_get_contents($externalImageUrl);
            if ($imageContent === false) {
                throw new \Exception("Không thể tải ảnh từ URL: {$externalImageUrl}");
            }

            $image = Image::make($imageContent);

            $originalImage = $image->encode('webp', 100);
            $imageStandard = (clone $image)->resize(500, null, fn($c) => $c->aspectRatio())->encode('webp', 100);
            $imageThumb300 = (clone $image)->resize(300, null, fn($c) => $c->aspectRatio())->encode('webp', 100);
            $imageThumb100 = (clone $image)->resize(100, null, fn($c) => $c->aspectRatio())->encode('webp', 100);
            $originalJPGImage = (clone $image)->encode('jpg', 100);

            Storage::disk('public')->put(self::DIRNAME . '/origin/' . $fullFileName, $originalImage);
            Storage::disk('public')->put(self::DIRNAME . '/' . $fullFileName, $imageStandard);
            Storage::disk('public')->put(self::DIRNAME . '/thumb_300/' . $fullFileName, $imageThumb300);
            Storage::disk('public')->put(self::DIRNAME . '/thumb_100/' . $fullFileName, $imageThumb100);
            Storage::disk('public')->put(self::DIRNAME . '/origin_jpg/' . $this->convertFileNameToJPG($fullFileName), $originalJPGImage);
        } catch (\Throwable $e) {
            Log::channel('kiotviet_bug')->error('Lỗi downloadImage: ' . $e->getMessage());
            Log::channel('kiotviet_bug')->error($e->getTraceAsString());
        }
    }

    public function convertFileNameToJPG($filename)
    {
        return  pathinfo($filename)['filename'] . ".jpg";
    }

    public function convertInternalName($externalImageUrl, $productKiot)
    {
        $info = pathinfo($externalImageUrl);
        $extImage = 'webp';

        $rawName = $productKiot['name'] . " " . $productKiot['id'];
        $fileName = $this->changelink($rawName); //result -> hang-hoa-idproduct

        $suffixNumber = 1;

        $producttImages = ProductImageModel::select("image")
            ->where('id_kiotviet_product', $productKiot['id'])
            ->get();

        $existedImages = [];
        foreach ($producttImages as $producttImage) {
            $imageInfo = pathinfo($producttImage->image);
            $existedImages[] = $imageInfo['filename'];
        }

        do {
            $isExistImage = true;
            $fullName = $fileName . "-" . sprintf("%02d", $suffixNumber);
            $fullFileName = $fullName . "." . $extImage;
            if (!in_array($fullName, $existedImages)) {
                $isExistImage = false;
            }
            $suffixNumber++;
        } while ($isExistImage);
        return $fullFileName;
    }

    public function getFullInternalUrl($fullImageName)
    {
        return env("KIOTVIET_INTERNAL_URL") . "/" . self::DIRNAME . '/' . $fullImageName;
    }

    public function getFullInternalThumbUrl($fullInternalImageUrl, $suffix = null)
    {
        $pathInfo = pathinfo($fullInternalImageUrl);
        $thumbPath = $fullInternalImageUrl;
        if ($suffix) {
            $thumbPath = $pathInfo["dirname"] . "/thumb_" . $suffix . "/" . $pathInfo["basename"];
        }
        return $thumbPath;
    }

    public function fixedUpdateImages()
    {
        $round = $this->getOption('fixedUpdateImages');
        if (!$round) {
            $round = 0;
        }
        $limit = 15;
        $offset = $round * $limit;

        $products = ProductModel::select("id_kiotviet", "code_kiotviet")
            ->where("update_kiotviet", '!=', "outofdate")
            ->orderBy("id", "asc")
            ->offset($offset)
            ->limit($limit)
            ->get();
        if (count($products)) {
            foreach ($products as $product) {
                $productKiotId = $product->id_kiotviet;
                Log::channel('kiotviet')->info("====================");
                Log::channel('kiotviet')->info($product->code_kiotviet);

                $currentImagesItems = ProductImageModel::where("id_kiotviet_product", $productKiotId)
                    ->orderBy("created_at", "asc")
                    ->get();

                $imageIndex = 0;
                foreach ($currentImagesItems as $currentImagesItem) {
                    $imageInfo = pathinfo($currentImagesItem->image);
                    $fileName = $imageInfo['filename'];
                    $fullFileName = $fileName . ".webp";
                    if (Storage::disk('public')->exists('kiotimages/' . $imageInfo['basename'])) {
                        $originalImage = Image::make($currentImagesItem->image)->encode('webp', 100);
                        $imageStandard = Image::make($currentImagesItem->image)->resize(500, null, function ($constraint) {
                            $constraint->aspectRatio();
                        })->encode('webp', 100);
                        $imageThumb300 = Image::make($currentImagesItem->image)->resize(300, null, function ($constraint) {
                            $constraint->aspectRatio();
                        })->encode('webp', 100);
                        $imageThumb100 = Image::make($currentImagesItem->image)->resize(100, null, function ($constraint) {
                            $constraint->aspectRatio();
                        })->encode('webp', 100);

                        $originalJPGImage = Image::make($externalImageUrl)->encode('jpg', 100);


                        Storage::disk('public')->put(self::DIRNAME . '/origin/' . $fullFileName, $originalImage);
                        Storage::disk('public')->put(self::DIRNAME . '/' . $fullFileName, $imageStandard);
                        Storage::disk('public')->put(self::DIRNAME . '/thumb_300/' . $fullFileName, $imageThumb300);
                        Storage::disk('public')->put(self::DIRNAME . '/thumb_100/' . $fullFileName, $imageThumb100);
                        Storage::disk('public')->put(self::DIRNAME . '/origin_jpg/' . $this->convertFileNameToJPG($fullFileName), $originalJPGImage);



                        $currentImagesItem->image = $this->getFullInternalUrl($fullFileName);
                        $currentImagesItem->thumb = $this->getFullInternalThumbUrl($currentImagesItem->image, 100);
                        $currentImagesItem->update_kiotviet = "update";
                        $currentImagesItem->save();

                        if (!$imageIndex) {
                            $profileProductUrl = $this->getFullInternalThumbUrl($currentImagesItem->image, '300');
                            $product = ProductModel::where('id_kiotviet', $productKiotId)
                                ->first();
                            if ($product) {
                                $product->image_kiotviet = $profileProductUrl;
                                $product->update_kiotviet = "update";
                                $product->save();
                            }
                        }
                        $imageIndex++;
                    } else {
                        $currentImagesItem->delete();
                    }
                }

                $newImagesItems = ProductImageModel::where("id_kiotviet_product", $productKiotId)
                    ->orderBy("created_at", "asc")
                    ->get();
                $images = [];
                foreach ($newImagesItems as $newImagesItem) {
                    $images[] = $newImagesItem->image;
                    Log::channel('kiotviet')->info($newImagesItem->image);
                }
                if ($images) {
                    $this->pushProductImagesInfo($productKiotId, $images);
                }
                Log::channel('kiotviet')->info("====================");
            }
            $totalItem = $round * $limit + count($products);
            $this->setOption(
                'fixedUpdateImages',
                $round + 1
            );
            $this->setOption(
                'fixedUpdateImagesNumberItem',
                $totalItem
            );
        }
    }


    public function removeImage($imageUrl)
    {
        $fileName = basename($imageUrl);
        $paths = [
            self::DIRNAME . '/origin/' . $fileName,
            self::DIRNAME . '/' . $fileName,
            self::DIRNAME . '/thumb_300/' . $fileName,
            self::DIRNAME . '/thumb_100/' . $fileName,
            self::DIRNAME . '/origin_jpg/' . $this->convertFileNameToJPG($fileName),
        ];
        try {
            Storage::disk('public')->delete($paths);
        } catch (\Throwable $e) {
            Log::warning("Không thể xóa ảnh: {$fileName}", [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function pushProductImagesInfo($productKiotId, $images)
    {
        Log::channel('kiotviet')->info("Thực hiện đẩy thông tin hình " . $productKiotId);
        $data['images'] = $images;
        PushProductToKiot::dispatch($productKiotId, $data, new KiotVietSyncProductService())
            ->onQueue('default')
            ->delay(now()->addSeconds(1));
    }

    public function pushOnDownloadImageQueue($imageUrl, $fullImageName)
    {
        Log::channel('kiotviet')->info("Thực hiện thêm ảnh thêm tên " . $imageUrl);
        $this->downloadImage($imageUrl, $fullImageName);
        Log::channel('kiotviet')->info("Đã thêm ảnh thêm tên " . $imageUrl);
    }
    public function pushOnRemoveImage($imageUrl)
    {
        Log::channel('kiotviet')->info("Thực hiện xóa link " . $imageUrl);
        $this->removeImage($imageUrl);
        Log::channel('kiotviet')->info("Đã xóa link " . $imageUrl);
    }
}

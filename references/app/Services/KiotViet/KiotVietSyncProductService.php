<?php

namespace App\Services\KiotViet;

use App\Jobs\KiotViet\SyncProductKiot;
use App\Jobs\KiotViet\RemoveProductKiot;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

use App\Models\ProductModel;
use App\Models\ProductLv1Model;
use App\Models\ProductLv2Model;
use App\Models\ProductLv3Model;

use App\Models\ProductPriceModel;
use App\Models\ProductImageModel;
use App\Models\ProductInventoryModel;
use App\Models\ProductUnitModel;
use App\Models\ProductAttributeModel;
use App\Models\ProductPriceEditModel;
use App\Models\PriceBookModel;

use App\Contracts\KiotViet\KiotVietImageServiceConstract;
use App\Services\KiotViet\KiotVietImageService;

use App\Contracts\KiotViet\KiotVietSyncProductServiceConstract;
use App\Api\KiotViet\KiotProduct;

use App\Services\KiotViet\SlugTrait;
use App\Services\KiotViet\ConfigTrait;
use Illuminate\Support\Carbon;
use App\Services\KiotViet\KiotVietStockService;

class KiotVietSyncProductService implements KiotVietSyncProductServiceConstract
{
    use SlugTrait;
    use ConfigTrait;

    private KiotVietImageServiceConstract $kiotImageService;
    private bool $isImageHost;
    const BRANCH_ID = 11354;


    public function __construct()
    {
        $this->kiotImageService = new KiotVietImageService;
        $this->isImageHost = env("KIOTVIET_IMAGE_HOST");
    }

    public function syncProduct($productInfo)
    {
        try {
            DB::transaction(function () use ($productInfo) {
                $this->syncProductInfo($productInfo);
                $this->syncProductPrices($productInfo);
                $this->synProductUnits($productInfo);
                $this->synProductAttributes($productInfo);
                $this->synProductWarehouse($productInfo);
                $this->synProductCustomPrices($productInfo);
                $this->synProductImages($productInfo);
            }, 5);
        } catch (\Throwable $e) {
            Log::channel("kiotviet_bug")->error($$productInfo['code']);
            Log::channel("kiotviet_bug")->error("Rollback do lỗi: " . $e->getMessage());
            Log::channel("kiotviet_bug")->error($e->getTraceAsString());
        }
    }


    public function removeProduct($productKiotId)
    {
        $data = [
            "update_kiotviet" => "outofdate"
        ];
        ProductModel::where('id_kiotviet', $productKiotId)->update($data);
        ProductPriceModel::where('id_kiotviet_product', $productKiotId)->delete();
        ProductUnitModel::where('id_kiotviet_product', $productKiotId)->delete();
        ProductAttributeModel::where('id_kiotviet_product', $productKiotId)->delete();
        ProductInventoryModel::where('id_kiotviet_product', $productKiotId)->delete();
        ProductPriceEditModel::where('id_kiotviet_product', $productKiotId)->delete();

        $this->deleteProductImages($productKiotId);
        ProductImageModel::where('id_kiotviet_product', $productKiotId)->delete();

        Log::channel('kiotviet')->info("Removed " . $productKiotId);
    }

    public function syncAllProducts()
    {
        try {
            $kiotProduct = new KiotProduct();
            $allProduct = $kiotProduct->getAllItems(0, 100);
            if (isset($allProduct['data'])) {
                foreach ($allProduct['data'] as $productInfo) {
                    Log::info($productInfo['name']);
                    $this->pushOnSyncProductQueue($productInfo, "update");
                }
            }
            $this->setOption(
                'kiot_last_modify_datetime_product',
                $allProduct['timestamp'],
                'last modify datetime kiot products'
            );
        } catch (\Exception $e) {
            Log::channel("kiotviet_bug")->info("syncAllProducts");
            Log::channel("kiotviet_bug")->info(print_r($e, 1));
        }
        return true;
    }

    public function syncModifiedProducts()
    {
        try {
            $time = $this->getOption('kiot_last_modify_datetime_product');

            $kiotProduct = new KiotProduct();
            $allProduct = $kiotProduct->getAllModifiedItems($time, 0, 100);

            //outofdate
            if (count($allProduct['removedIds']) > 0) {
                foreach ($allProduct['removedIds'] as $id) {
                    Log::channel('kiotviet')->info("Removing " . $id);
                    $this->pushOnSyncProductQueue($id, "remove");
                }
            }

            if (isset($allProduct['data'])) {
                foreach ($allProduct['data'] as $productInfo) {
                    Log::channel('kiotviet')->info($productInfo['name']);
                    $this->pushOnSyncProductQueue($productInfo, "update");
                }
            }

            $this->setOption(
                'kiot_last_modify_datetime_product',
                $allProduct['timestamp'],
                'last modify datetime kiot products'
            );
        } catch (\Exception $e) {
            Log::channel("kiotviet_bug")->info("lỗi syncModifiedProducts");
            Log::channel("kiotviet_bug")->info(print_r($e, 1));
        }
    }

    public function getProducts($kiotProductId)
    {
        $kiotProduct = new KiotProduct();
        $product = $kiotProduct->getItemFromID($kiotProductId);
        return $product;
    }

    public function pushProductToKiotViet($productKiotId, $data)
    {
        $kiotProduct = new KiotProduct();
        return $kiotProduct->updateItem($productKiotId, $data);
    }

    private function pushOnSyncProductQueue($productInfo, $type = "update")
    {
        if ($type == "update") {
            SyncProductKiot::dispatch($productInfo, $this)
                ->delay(now()->addSeconds(1));
        } elseif ($type == "remove") {
            $id = $productInfo;
            RemoveProductKiot::dispatch($id, $this)
                ->delay(now()->addSeconds(1));
        }
    }

    private function syncProductInfo(&$productKiot)
    {
        //sync lv1
        $create = false;
        $product = ProductModel::where('id_kiotviet', $productKiot['id'])
            ->first();

        if (!$product) {
            $create = true;
            $product = new ProductModel;
            $product->id_kiotviet = $productKiot['id'];
            $product->update_kiotviet = "new";
        } else {
            $product->update_kiotviet = "update";
        }

        $product->bar_code = isset($productKiot['barCode']) ? $productKiot['barCode'] : null;
        $product->title = $productKiot['name'];
        $product->full_title = $productKiot['fullName'];

        if ($create) {
            if (isset($productKiot['masterProductId'])) {
                $product->slug = $this->changelink($product->title . '-' . $productKiot['id']);
            } else {
                $product->slug = $this->changelink($product->title);
            }
            //check
            $check = true;
            $slug = $product->slug;
            while ($check > 0) {
                $check = ProductModel::where('slug', $slug)->count();
                if ($check > 0) {
                    $slug = $product->slug . '-' . rand(1000, 9999);
                } else {
                    $product->slug = $slug;
                }
            }
        }

        if (isset($productKiot['images'])) {
            $product->image_kiotviet = $productKiot['images'][0];
        }

        $this->setCategories($product, $productKiot);

        $product->code_kiotviet = $productKiot['code'];
        $product->brand = isset($productKiot['tradeMarkName']) ? $productKiot['tradeMarkName'] : null;

        $product->id_master_product = isset($productKiot['masterProductId']) ? $productKiot['masterProductId'] : null;
        $product->id_master_unit = isset($productKiot['masterUnitId']) ? $productKiot['masterUnitId'] : null;
        $product->allow_sale = $productKiot['allowsSale'];
        $product->status = ($productKiot['isActive']) ? 1 : 0;

        $product->save();
    }
    private function setCategories(&$product, &$productKiot)
    {
        $categories = ProductLv3Model::select('id_kiotviet', 'id_kiotviet_lv2', 'id_kiotviet_lv1')
            ->where('id_kiotviet', $productKiot['categoryId'])
            ->first();
        if ($categories) {
            $product->id_kiotviet_lv3 = $categories->id_kiotviet;
            $product->id_kiotviet_lv2 = $categories->id_kiotviet_lv2;
            $product->id_kiotviet_lv1 = $categories->id_kiotviet_lv1;
        } else {
            $categories = ProductLv2Model::select('id_kiotviet', 'id_kiotviet_lv1')
                ->where('id_kiotviet', $productKiot['categoryId'])
                ->first();
            if ($categories) {
                $product->id_kiotviet_lv2 = $categories->id_kiotviet;
                $product->id_kiotviet_lv1 = $categories->id_kiotviet_lv1;
            } else {
                $categories = ProductLv1Model::select('id_kiotviet')
                    ->where('id_kiotviet', $productKiot['categoryId'])
                    ->first();
                $product->id_kiotviet_lv1 = $categories->id_kiotviet;
            }
        }
    }
    private function syncProductPrices(&$productKiot)
    {

        $productKiot['priceBooks'] = $productKiot['priceBooks'] ?? [];
        $bookIds = collect($productKiot['priceBooks'])->pluck('priceBookId')->push(1000000);
        ProductPriceModel::where('id_kiotviet_product', $productKiot['id'])
            ->whereNotIn('id_kiotviet_book', $bookIds)
            ->delete();

        $productPrice = ProductPriceModel::where('id_kiotviet_product', $productKiot['id'])
            ->where('id_kiotviet_book', 1000000)
            ->first();
        if (!$productPrice) {
            $productPrice = new ProductPriceModel;
            $productPrice->id_kiotviet_product = $productKiot['id'];
            $productPrice->id_kiotviet_book = 1000000;
            $productPrice->book_description = 'default';
            $productPrice->status = 1;

            $productPrice->update_kiotviet = "new";
        } else {
            $productPrice->update_kiotviet = "update";
        }
        $productPrice->price = $productKiot['basePrice'];
        $productPrice->save();
        unset($productPrice);

        if (isset($productKiot['priceBooks'])) {
            foreach ($productKiot['priceBooks'] as $priceBook) {
                $productPrice = ProductPriceModel::where('id_kiotviet_product', $priceBook['productId'])
                    ->where('id_kiotviet_book', $priceBook['priceBookId'])
                    ->first();
                if (!$productPrice) {
                    $productPrice = new ProductPriceModel;
                    $productPrice->id_kiotviet_product = $priceBook['productId'];
                    $productPrice->id_kiotviet_book = $priceBook['priceBookId'];
                    $productPrice->book_description = $priceBook['priceBookName'];

                    $productPrice->update_kiotviet = "new";
                } else {
                    $productPrice->update_kiotviet = "update";
                }
                $productPrice->price = $priceBook['price'];
                $productPrice->status = ($priceBook['isActive']) ? 1 : 0;

                $productPrice->save();
            }
        }
    }

    private function synProductCustomPrices(&$productKiot)
    {
        $product = ProductModel::select('created_at')
            ->where('id_kiotviet', $productKiot['id'])
            ->first();
        $priceBooks = PriceBookModel::select('id_kiotviet_book')->get();
        $productInventory = ProductInventoryModel::where('id_kiotviet_product', $productKiot['id'])
            ->where('branch_id', self::BRANCH_ID)
            ->first();
        $cost = ($productInventory) ? (float) $productInventory->cost : 0;

        foreach ($priceBooks as $priceBook) {
            $productCustomPrice = ProductPriceEditModel::where('id_kiotviet_product', $productKiot['id'])
                ->where('id_kiotviet_book', $priceBook->id_kiotviet_book)
                ->first();

            if (!$productCustomPrice) {
                $productCustomPrice = new ProductPriceEditModel();
                $productCustomPrice->id_kiotviet_product = $productKiot['id'];
                $productCustomPrice->id_kiotviet_book = $priceBook->id_kiotviet_book;
                $productCustomPrice->update_price = 0;
                $productCustomPrice->price_type = 1;
                $productCustomPrice->update_kiotviet = 'new';
                $productCustomPrice->kiotviet_sync_status = 'update';
                $productCustomPrice->created_at = $product->created_at;
            } else {
                $productCustomPrice->update_kiotviet = 'update';
            }
            $customBasePrice = (float) $productCustomPrice->update_price;
            $baseCost = ($customBasePrice > 0) ? $customBasePrice : $cost;
            $productPrice = ProductPriceModel::where('id_kiotviet_product', $productKiot['id'])
                ->where('id_kiotviet_book', $priceBook->id_kiotviet_book)
                ->first();

            $productCustomPrice->price_value = 0;
            $productCustomPrice->price_unit = ($productPrice->price) ?? NULL;

            if ($baseCost && $productPrice && $productPrice->price) {
                $price = (float)$productCustomPrice->price_unit;
                if ($productCustomPrice->price_type) {
                    $productCustomPrice->price_value = (($price - $baseCost) / $baseCost) * 100;
                } else {
                    $productCustomPrice->price_value = $price - $baseCost;
                }
            }

            $productCustomPrice->save();
        }
    }
    private function synProductImages(&$productKiot)
    {
        //không đồng bộ sản phẩm unit con (sài chung với sản phẩm gốc)
        if (isset($productKiot['masterUnitId'])) {
            return;
        }

        $productKiotId = $productKiot["id"];

        if (!isset($productKiot["images"]) || empty($productKiot["images"])) {
            $this->deleteProductImages($productKiotId);
            return;
        }
        $newImages = $productKiot["images"];

        $this->deleteRedundantProductImages($newImages, $productKiotId);

        $isNewKiotVietImage = false;
        $imageIndex = 0;
        foreach ($newImages as $kiotImageUrl) {
            if ($this->isImageHost) {
                if ($this->isImageOnKiot($kiotImageUrl)) {
                    $isNewKiotVietImage = true;

                    $fullImageName = $this->kiotImageService->convertInternalName($kiotImageUrl, $productKiot);
                    $this->kiotImageService->pushOnDownloadImageQueue($kiotImageUrl, $fullImageName);

                    $fullInternalImageUrl = $this->kiotImageService->getFullInternalUrl($fullImageName);
                } else {
                    $fullInternalImageUrl = $kiotImageUrl;
                }
            } else {
                $fullInternalImageUrl = $kiotImageUrl;
            }

            $fullInternalThumbUrl = $this->kiotImageService->getFullInternalThumbUrl($fullInternalImageUrl, '100');

            $productImage = ProductImageModel::where('id_kiotviet_product', $productKiotId)
                ->where('image', $fullInternalImageUrl)
                ->first();
            if (!$productImage) {
                $productImage = new ProductImageModel;
                $productImage->id_kiotviet_product = $productKiotId;
                $productImage->image = $fullInternalImageUrl;
                $productImage->thumb = $fullInternalThumbUrl;
                $productImage->update_kiotviet = "new";
                $productImage->save();
            }

            if (!$imageIndex) {
                $profileProductUrl = $this->kiotImageService->getFullInternalThumbUrl($fullInternalImageUrl, '300');
                $product = ProductModel::where('id_kiotviet', $productKiotId)
                    ->first();
                if ($product) {
                    $product->image_kiotviet = $profileProductUrl;
                    $product->update_kiotviet = "update";
                    $product->save();
                }
            }

            $imageIndex++;
        }
        if ($isNewKiotVietImage) {
            $this->pushNewImagesToKiotViet($productKiotId);
        }
    }
    private function isImageOnKiot($image)
    {
        $pattern = env("KIOTVIET_INTERNAL_URL_REGEX");
        $isLocalImage = preg_match($pattern, $image, $matches);
        return !$isLocalImage;
    }
    private function deleteProductImages($productKiotId)
    {
        $productImages = ProductImageModel::where('id_kiotviet_product', $productKiotId)->get();
        foreach ($productImages as $productImage) {
            $imageUrl = $productImage->image;

            if (!$this->isImageOnKiot($imageUrl)) {
                $this->kiotImageService->pushOnRemoveImage($imageUrl);
            }
            $productImage->delete();
        }
    }
    private function deleteRedundantProductImages($newImages, $productKiotId)
    {
        $currentImagesItems = ProductImageModel::where('id_kiotviet_product', $productKiotId)->get();
        foreach ($currentImagesItems as $currentImagesItem) {
            if (!in_array($currentImagesItem->image, $newImages)) {
                if (!$this->isImageOnKiot($currentImagesItem->image)) {
                    $this->kiotImageService->pushOnRemoveImage($currentImagesItem->image);
                }
                $currentImagesItem->delete();
            } else {
                if ($this->isImageOnKiot($currentImagesItem->image)) {
                    $currentImagesItem->delete();
                }
            }
        }
    }
    private function pushNewImagesToKiotViet($productKiotId)
    {
        $currentImagesItems = ProductImageModel::select("image")
            ->where("id_kiotviet_product", $productKiotId)
            ->orderBy("created_at", "asc")
            ->get();
        $images = [];
        foreach ($currentImagesItems as $currentImagesItem) {
            $images[] = $currentImagesItem->image;
        }
        if ($images) {
            $data = ['images' => $images];
            $this->pushProductToKiotViet($productKiotId, $data);
        }
    }

    private function synProductUnits(&$productKiot)
    {

        $productUnit = ProductUnitModel::where('id_kiotviet_product', $productKiot['id'])
            ->first();

        if (!$productUnit) {
            $productUnit = new ProductUnitModel;
            $productUnit->id_kiotviet_product = $productKiot['id'];

            $productUnit->update_kiotviet = "new";
        } else {
            $productUnit->update_kiotviet = "update";
        }

        $productUnit->unit = (isset($productKiot['unit'])) ? $productKiot['unit'] : null;
        $productUnit->weight = (isset($productKiot['weight'])) ? $productKiot['weight'] : null;
        $productUnit->conversion_value = $productKiot['conversionValue'];
        $productUnit->type = "default";

        $productUnit->save();
    }
    private function synProductAttributes(&$productKiot)
    {
        $productKiotId = $productKiot["id"];
        ProductAttributeModel::where('id_kiotviet_product', $productKiotId)->delete();

        if (!isset($productKiot["attributes"])) {
            return;
        }
        $attributes = $productKiot["attributes"];

        $attributeNames = [];
        foreach ($attributes as $attribute) {
            $attributeNames[] = $attribute["attributeName"];
        }

        foreach ($attributes as $attribute) {
            $productAttribute = ProductAttributeModel::where('id_kiotviet_product', $productKiotId)
                ->where("name", $attribute['attributeName'])
                ->first();

            if (!$productAttribute) {
                $productAttribute = new ProductAttributeModel;
                $productAttribute->id_kiotviet_product = $productKiot['id'];
                $productAttribute->name = $attribute['attributeName'];

                $productAttribute->update_kiotviet = "new";
            } else {
                $productAttribute->update_kiotviet = "update";
            }
            $productAttribute->value = $attribute['attributeValue'];

            $productAttribute->save();
            unset($productAttribute);
        }
    }
    private function synProductWarehouse(&$productKiot)
    {
        $productKiotId = $productKiot["id"];

        if (!isset($productKiot['masterUnitId']) && !isset($productKiot['inventories'])) {
            throw new \Exception('Sản phẩm chính' . $productKiot['code'] . ' không có trường kho.');
        }

        $kiotVietStockService = new KiotVietStockService();
        $inventories = $productKiot["inventories"];
        if (isset($productKiot['masterUnitId'])) {
            $inventories = $kiotVietStockService->getUnitProductInventory($productKiot);
        }

        $productKiotInventories = $productKiot['inventories'] ?? [];
        $branchIds = collect($productKiotInventories)->pluck('branchId');
        ProductInventoryModel::where('id_kiotviet_product', $productKiot['id'])
            ->whereNotIn('branch_id', $branchIds)
            ->delete();

        foreach ($inventories as $inventory) {
            $kiotVietStockService->saveNewStock($inventory);
        }
    }

    public function removeOutOfDateItems()
    {
        $targetDate = Carbon::now()->subMonths(3)->toDateTimeString();
        $outOfDateProducts = ProductModel::where("update_kiotviet", "outofdate")
            ->where('updated_at', '<', $targetDate)
            ->get();
        foreach ($outOfDateProducts as $product) {
            $productKiotId = $product->id_kiotviet;
            ProductPriceModel::where('id_kiotviet_product', $productKiotId)->delete();
            ProductUnitModel::where('id_kiotviet_product', $productKiotId)->delete();
            ProductAttributeModel::where('id_kiotviet_product', $productKiotId)->delete();
            ProductInventoryModel::where('id_kiotviet_product', $productKiotId)->delete();

            $this->deleteProductImages($productKiotId);
            ProductImageModel::where('id_kiotviet_product', $productKiotId)->delete();

            ProductModel::where('id_kiotviet', $product->id_kiotviet)->delete();
        }
    }
}

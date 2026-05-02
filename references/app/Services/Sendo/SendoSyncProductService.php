<?php

namespace App\Services\Sendo;

use Illuminate\Support\Facades\Log;

use App\Contracts\Repositories\ProductRepoContract;
use App\Repositories\ProductRepo;

use App\Api\Sendo\SendoProduct;
use App\Jobs\Sendo\PushProductToSendoJob;

use Image;
use Illuminate\Support\Facades\Storage;

use App\Contracts\Sendo\SendoSyncProductServiceContract;
class SendoSyncProductService implements SendoSyncProductServiceContract
{
    private ProductRepoContract $productRepo;
    private SendoProduct $sendoProduct;
    private string $imageURL;
    private bool $isEnabledPushProduct;

    public function __construct(){
        $this->productRepo = new ProductRepo();
        $this->sendoProduct = new SendoProduct();
        $this->imageURL = env("IMAGE_URL");
        $this->isEnabledPushProduct = env("SENDO_PUSH_PRODUCT_ENABLE");

    }

    public function pushProductToSendo(){
        if(!$this->isEnabledPushProduct){
            return true;
        }
        $masterProductIds = $this->getBuildPushProducts();

        foreach($masterProductIds as $id){
            $product = $this->productRepo->getBunchOfProductWithExchange($id, 7401);
            
            $filteredProductDatas = $this->getBunchOfProductData($product);
            foreach($filteredProductDatas as $filteredProductData){
                if(!$filteredProductData['handOn']){
                    Log::channel('sendo')->info('handOnzzzxxx');
                }
                if($filteredProductData){
                    $productData = $this->mappingProductParams($filteredProductData);
                    $this->pushOnQueue($productData);
                }
            }
        }

        return $masterProductIds;
    }

    private function pushOnQueue($attributes){
        PushProductToSendoJob::dispatch($attributes, $this)
        ->delay(now()->addSeconds(5));
    }

    public function pushBuiltProductToSendo($productAttributes){
        return $this->sendoProduct->pushProductToSendo($productAttributes);
    }

    public function getBunchOfProductData($product){
        $productData[] = $this->getProductData($product, $product);
        foreach($product->dependentProducts as $childProduct){
            $productData[] = $this->getProductData($childProduct, $product);
        }
        $removedProductData = [];
        foreach($productData as $targetedProduct){
            if($targetedProduct != null){
                $removedProductData[] = $targetedProduct;
            }
        }

        uasort($removedProductData, function ($a, $b) {
            if ($a['id_master_unit'] == null && $b['id_master_unit'] == null){
                return 0;
            }
            return ($b['id_master_unit'] == null) ? 1 : -1;
        });

        $productMasterUnitGroup = [];
        foreach($removedProductData as $targetedProduct){
            if($product['id_master_unit']){
                $masterUnitId = $targetedProduct['id_master_unit'];
            }else{
                $masterUnitId = $targetedProduct['id_kiotviet'];
            }
            $productMasterUnitGroup[$masterUnitId][] = $targetedProduct;
        }

        $filteredProducts = [];
        foreach($productMasterUnitGroup as $sameMasterUnitProducts){
            foreach($sameMasterUnitProducts as $product){
                if(
                    $product['price'] >= 8000
                    && $product['handOn']
                ){
                    $filteredProducts[] = $product;
                    break;
                }
            }
        }

        return $filteredProducts;
    }
    private function getProductData($product, $masterProduct){
        $data = null;

        if($product->id_master_unit){
            $dependentProducts = $masterProduct->dependentProducts->keyBy('id_kiotviet');
            if($masterProduct->id_kiotviet == $product->id_master_unit){
                $productImagesSource = $masterProduct->images;
            } elseif (isset($dependentProducts[$product->id_master_unit]))
            {
                $productImagesSource = $dependentProducts[$product->id_master_unit]->images;
            }else{
                $productImagesSource = $product->images;
            }
        } else {
            $productImagesSource = $product->images;
        }

        if(
            $product->productLv3->sendoSyncCategoryLv4
            && (isset($product->prices[0]->price))
            && count($productImagesSource) > 0
            && $product->code_kiotviet
        ){
            $attr_str = "";
            if(count($product->attributes) >0){
                foreach($product->attributes as $attribute){
                    $attr_str .= " - ". $attribute->value;
                }
            }
            $data = [
                'id' => $product->id,
                'title' => $product->title,
                'sku' => $product->code_kiotviet,
                'id_kiotviet' => $product->id_kiotviet,
                'sendoLv4Id' => $product->productLv3->sendoSyncCategoryLv4->sendo_lv4_id,
                'attributes' => $attr_str,
    
                'price' => (isset($product->prices[0]->price)) ? (int) $product->prices[0]->price : null,
                'unit' => (isset($product->unit->unit)) ? $product->unit->unit : null,
                'weight' => (isset($product->unit->weight)) ? $product->unit->weight : 100,

                'id_master_unit' => $product->id_master_unit,

                'content' => $this->changeJPGImageInContent($masterProduct->content),
                'meta_title' => $masterProduct->meta_title,
                'meta_description' => $masterProduct->meta_description,
                'meta_keywords' => $masterProduct->meta_keywords,
            ];
            $handOn = 0;
            foreach($product->activeInvetories as $invetory ){
                if($invetory->on_hand){
                    $handOn += $invetory->on_hand;
                }
            }
            $productImages = [];
            foreach($productImagesSource as $index => $image ){
                if($index == 0){
                    $data["image"] = $this->getJPGImage($image->image);
                }
                $productImages[] = $this->getJPGImage($image->image);
            }
            $data['handOn'] = $handOn;
            $data['images'] = $productImages;

        }else{
            $message = $product->title. " - " . $product->id_kiotviet;
            if(!$product->productLv3->sendoSyncCategoryLv4){
                $message = $message . ' - chưa mapping danh mục';
            }
            if(!isset($product->prices[0]->price)){
                $message = $message . ' - chưa có giá TMDT';
            }
            if(count($productImagesSource) <= 0){
                $message = $message . ' - không có ảnh';
            }
            if(!$product->code_kiotviet){
                $message = $message . ' - không có code đồng bộ kiot';
            }
            Log::channel('sendo')->info($message);
        }
        return $data;
    }
    private function getJPGImage($image){
        $image = str_replace(".webp", ".jpg", $image);
        $image = str_replace("upload/kiotviet/", "upload/kiotviet/origin_jpg/", $image);
        return $image;
    }
    private function changeJPGImageInContent($content){
        $content = str_replace(".webp", ".jpg", $content);
        
        $content = str_replace("upload/images/product/details/", "upload/images/product/details/origin_jpg/", $content);
        $content = str_replace("../../../", $this->imageURL . "/", $content);

        return $content;
    }

    private function getBuildPushProducts($periodTime = null){
        $targetedDatetime = null;
        if($periodTime){
            $dateTime = new \DateTime();
            $currentDatetime = $dateTime->format("Y-m-d H:i:s");
            $targetedTimestamp = strtotime($currentDatetime) - ($periodTime*60);
            $targetedDatetime = date("Y-m-d H:i:s", $targetedTimestamp);
        }

        $existProducts = true;
        $round = 1;
        $numberItems = 100;
        $masterProductIds = [];
        while($existProducts){
            $products = $this->productRepo->getSendoActivedMasterProductIds($targetedDatetime, $round, $numberItems);
            foreach ($products as $product) {
                $masterProductIds[] = $product->id;
            }

            if(!count($products)){
                $existProducts = false;
            }
            unset($products);
            $round++;
        }

        return $masterProductIds;
    }

    private function mappingProductParams($productData){
        $product["id"] = $this->getSendoProductId($productData["sku"]);
        $product["name"] = $productData['title']. $productData['attributes']. " - " .$productData['unit'];
        $product["sku"] = $productData['sku'];
        $product["price"] = $productData['price'];
        $product["weight"] = (int) $productData['weight'];
        $product["stock_availability"] = !!$productData['handOn'];
        
        $product["description"] = $productData['content'];
        $product["cat_4_id"] = $productData['sendoLv4Id'];
        // $product["seo_keyword"] = $productData['meta_keywords'];
        // $product["seo_title"] = $productData['meta_title'];
        // $product["seo_description"] = $productData['meta_description'];
        $product["unit_id"] = 1;
        $product["stock_quantity"] = $productData['handOn'];
        $product["avatar"]["picture_url"] = $productData['image'];
        $product["pictures"] = [];
        foreach($productData['images'] as $image){
            $product["pictures"][]['picture_url'] = $image;
        }

        $product["is_promotion"] = false;
        $product["extended_shipping_package"]["is_using_instant"] = false;
        $product["extended_shipping_package"]["is_using_in_day"] = false;
        $product["extended_shipping_package"]["is_using_standard"] = true;
        $product["extended_shipping_package"]["is_self_shipping"] = false;

        $product["is_config_variant"] = false;
        $product["voucher"]["product_type"] = 1;
        $product["voucher"]["is_check_date"] = false;

        return $product;
    }

    public function jpgCreate(){
        $pathDir = 'storage/app/public/images/product/details';
        if ($handle = opendir($pathDir)) {

            while (false !== ($entry = readdir($handle))) {
        
                if ($entry != "." && $entry != "..") {

                    $externalImageUrl = $pathDir . "/" . $entry;
                    if(is_file($externalImageUrl))
                    {
                        $contentType = mime_content_type($externalImageUrl);
                        if(in_array($contentType, ['image/jpg', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'])){
                            if(!file_exists($pathDir . "/origin_jpg/" . $this->convertFileNameToJPG($entry))){
                                $originalImage = Image::make($externalImageUrl)->encode('jpg', 100);
                                Storage::disk('public')->put('images/product/details/origin_jpg/'.$this->convertFileNameToJPG($entry), $originalImage);
                            }
                        }
                    }
                }
            }
        
            closedir($handle);
        }
        $pathDir = 'storage/app/public/kiotviet';
        if ($handle = opendir($pathDir)) {
            while (false !== ($entry = readdir($handle))) {
                if ($entry != "." && $entry != "..") {
                    $externalImageUrl = $pathDir . "/origin/" . $entry;
                    if(is_file($externalImageUrl))
                    {
                        $contentType = mime_content_type($externalImageUrl);
                        if(in_array($contentType, ['image/jpg', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'])){
                            if(!file_exists($pathDir . "/origin_jpg/" . $this->convertFileNameToJPG($entry))){
                                $originalImage = Image::make($externalImageUrl)->encode('jpg', 100);
                                Storage::disk('public')->put('kiotviet/origin_jpg/'.$this->convertFileNameToJPG($entry), $originalImage);
                            }
                        }
                    }
                }
            }
        
            closedir($handle);
        }
    }
    private function convertFileNameToJPG($filename){
        return  pathinfo($filename)['filename'].".jpg";
    }

    public function getSendoProductId($SKU){
        $result = $this->sendoProduct->getProductBySKU($SKU);
        if(isset($result['result']['id'])){
            return $result['result']['id'];
        }
        return 0;
    }
}

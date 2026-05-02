<?php

namespace App\Services\GoogleShopping;

use MOIREI\GoogleMerchantApi\Facades\ProductApi;

use App\Contracts\Repositories\ProductRepoContract;
use App\Repositories\ProductRepo;

use App\Jobs\GoogleShopping\PushProductToGoogleShopping;
use Illuminate\Support\Facades\Log;

use App\Contracts\ThirdPartyExchanges\ThirdPartySyncDataConstract;

class GoogleShoppingService implements ThirdPartySyncDataConstract
{
    private ProductRepoContract $productRepo;
    private string $isEnableGoogleShopping;

    function __construct(){
        set_time_limit(300);
        $this->productRepo = new ProductRepo();
        $this->isEnableGoogleShopping = env("GOOGLE_SHOPPING_PUSH_PRODUCT_ENABLE");

    }

    function setLastestProduct($periodTime = 120){
        $this->getBuildPushProducts($periodTime);
        return true;
    }

    function getAllActivedProduct(){
        return $this->getBuildPushProducts();
    }

    private function getBuildPushProducts($periodTime = null){
        if(!$this->isEnableGoogleShopping){
            Log::channel('ggshoping')->info("googleshopping service is disabled");
        }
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
        while($existProducts){
            $products = $this->productRepo->getGoogleActivedMasterProducts($targetedDatetime, $round, $numberItems);
            foreach ($products as $product) {
                $attributes = $this->buildGoogleShoppingData($product);
                $this->pushOnQueue($attributes);
            }

            if(!count($products)){
                $existProducts = false;
            }
            unset($products);
            $round++;
        }

        return true;
    }

    function update($attributes){
        Log::channel('ggshoping')->info("start handling");
        Log::channel('ggshoping')->info($attributes['name']);
        $response = "";
        ProductApi::merchant('tuyetson')->insert(function($product) use ($attributes){
            $product->with([
                    'id' => $attributes['id'], // maps to offerId (if set in config)
                    'name' => $attributes['name'],
                    'ProductUnitPricingMeasure' => [
                        'value' => 1,
                        'unit' => $attributes['unit'],
                    ]
                ])
                ->contentLanguage($attributes['contentLanguage'])
                ->targetCountry($attributes['targetCountry'])
                ->link($attributes['link'])
                ->imageLink($attributes['imageLink'])
                ->additionalImageLinks($attributes['additionalImageLinks'])
                ->inStock($attributes['inStock'])
                ->condition($attributes['condition'])
                ->description($attributes['description'])
                ->brand($attributes['brand']);
                if(!$attributes["inStock"]){
                    $product->preorder(true);
                }
                if($attributes["offers"]["price"]){
                    $product->price($attributes["offers"]["price"], $attributes["offers"]["priceCurrency"]);
                }
        })->then(function($data){
            $response = 'Product inserted';
            Log::channel('ggshoping')->info("handled");
        })->otherwise(function(){
            $response = 'Insert failed';
        })->catch(function($e){
            dump($e);
        });
        return $response;
    }

    private function buildGoogleShoppingData(&$product){
        $attributes = [
            'id' => $product->code_kiotviet,
            'name' => $product->title,
            'contentLanguage' => 'vi',
            'targetCountry' => 'VN',
            'link' => route("front.product.detail",["slug" => $product->slug]),
            'description' => $product->description,
            'brand' => $product->brand,
        ];

        $attributes['imageLink'] = null;
        $attributes['additionalImageLinks'] = [];
        if(isset($product->images)) {
            foreach ($product->images as $keyImage => $image){
                if($keyImage === 0){
                    $attributes['imageLink'] = $image->image;
                } else{
                    $attributes['additionalImageLinks'][] = $image->image;
                }
            }
        }

        $attributes["offers"]["priceCurrency"] = "VND";
        $attributes["offers"]["price"] = (isset($product->prices[0])) ? $product->prices[0]->price : null;

        // $attributes["inStock"] = false;
        // if(isset($product->activeInvetories)){
        //     $onHand = 0;
        //     foreach($product->activeInvetories as $invetory){
        //         $onHand += $invetory->on_hand;
        //     }
        //     if($onHand){
        //         $attributes["inStock"] = true;
        //     }
        // }
        $attributes["inStock"] = true;

        $attributes["unit"] = "Đơn Vị";
        if(isset($product->unit)){
            $attributes["unit"] = $product->unit->unit;
            $attributes["name"] = $attributes['name']. " - (".$attributes["unit"].")";
        }

        $attributes["condition"] = "new";
        if(
            $product->attribute && $product->attribute->name === "TÌNH TRẠNG" &&
            ($product->attribute->value ==="CŨ" || $product->attribute->value ==="Đã sử dụng")
        ){
            $attributes["condition"] = "used";
        }
        return $attributes;
    }

    private function pushOnQueue($attributes){
        PushProductToGoogleShopping::dispatch($attributes, $this)
        ->delay(now()->addSeconds(5));
    }

}



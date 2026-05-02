<?php

namespace App\Services\GoogleShopping;

use App\Contracts\Repositories\ProductRepoContract;
use App\Repositories\ProductRepo;

use App\Jobs\GoogleShopping\PushProductToGoogleShopping;
use Illuminate\Support\Facades\Log;

use App\Contracts\ThirdPartyExchanges\ThirdPartySyncDataConstract;
use App\Services\GoogleShopping\MerchantApiService;
use Illuminate\Support\Facades\Http;


class MerchantApiProductService implements ThirdPartySyncDataConstract
{
    private ProductRepoContract $productRepo;
    private string $isEnableGoogleShopping;
    private MerchantApiService $merchantApiService;

    function __construct()
    {
        $this->productRepo = new ProductRepo();
        $this->merchantApiService = new MerchantApiService();
        $this->isEnableGoogleShopping =  config('services.google.google_shopping_push_product_enable');
    }

    function setLastestProduct($periodTime = 120)
    {
        $this->getBuildPushProducts($periodTime);
        return true;
    }

    function getAllActivedProduct()
    {
        return $this->getBuildPushProducts();
    }

    private function getBuildPushProducts($periodTime = null)
    {
        if (!$this->isEnableGoogleShopping) {
            Log::channel('ggshoping')->info("googleshopping service is disabled");
        }
        $targetedDatetime = null;
        if ($periodTime) {
            $dateTime = new \DateTime();
            $currentDatetime = $dateTime->format("Y-m-d H:i:s");
            $targetedTimestamp = strtotime($currentDatetime) - ($periodTime * 60);
            $targetedDatetime = date("Y-m-d H:i:s", $targetedTimestamp);
        }

        $existProducts = true;
        $round = 1;
        $numberItems = 100;
        while ($existProducts) {
            $products = $this->productRepo->getGoogleActivedMasterProducts($targetedDatetime, $round, $numberItems);
            foreach ($products as $product) {
                $attributes = $this->buildGoogleShoppingData($product);
                $this->pushOnQueue($attributes);
            }

            if (!count($products)) {
                $existProducts = false;
            }
            unset($products);
            $round++;
        }

        return true;
    }

    public function update($attributes)
    {
        Log::channel('ggshoping')->info("start handling merchant v1 api");
        Log::channel('ggshoping')->info($attributes['name']);
        $accessToken = $this->merchantApiService->getAccessToken();
        $merchantShopId = $this->merchantApiService->getMerchantShopId();
        $dataSources = $this->merchantApiService->getMerchantDatasourceName();
        $payload = $this->mapToProductInput($attributes);
        $url = "https://merchantapi.googleapis.com/products/v1/accounts/{$merchantShopId}/productInputs:insert?dataSource={$dataSources}";
        $response = Http::withToken($accessToken)
            ->timeout(10)
            ->acceptJson()
            ->post($url, $payload);

        if ($response->failed()) {
            Log::channel('ggshoping')->error('Google Merchant API error', [
                'status' => $response->status(),
                'body'   => $response->body()
            ]);
        }

        return [
            'status' => $response->status(),
            'body'   => $response->json()
        ];
    }

    private function buildGoogleShoppingData(&$product)
    {
        $attributes = [
            'offerId' => $product->code_kiotviet,
            'name' => $product->title,
            'contentLanguage' => 'vi',
            'targetCountry' => 'VN',
            'link' => route("front.product.detail", ["slug" => $product->slug]),
            'description' => $product->description,
            'brand' => $product->brand,
        ];
        if (!empty($product->bar_code)) {
            $attributes['gtin'] = $product->bar_code;
        }
        $attributes['imageLink'] = null;
        $attributes['additionalImageLinks'] = [];
        if (isset($product->images)) {
            foreach ($product->images as $keyImage => $image) {
                if ($keyImage === 0) {
                    $attributes['imageLink'] = $image->image;
                } else {
                    $attributes['additionalImageLinks'][] = $image->image;
                }
            }
        }

        $price = (isset($product->prices[0])) ? (int)$product->prices[0]->price : 0;
        $attributes["price"] =  [
            "currency" => "VND",
            "value" => (string)$price,
        ];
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
        $attributes["availability"] = "IN_STOCK";

        if (isset($product->unit)) {
            $attributes["name"] = $attributes['name'] . " - (" . $product->unit->unit . ")";
        }

        $attributes["condition"] = "NEW";
        if (
            $product->attribute && $product->attribute->name === "TÌNH TRẠNG" &&
            ($product->attribute->value === "CŨ" || $product->attribute->value === "Đã sử dụng")
        ) {
            $attributes["condition"] = "USED";
        }
        $attributes["googleProductCategory"] = "212";

        return $attributes;
    }

    function mapToProductInput(array $product): array
    {
        $productInput = [
            'offerId' => $product['offerId'],
            'contentLanguage' => $product['contentLanguage'],
            'feedLabel' => $product['targetCountry'],
            'productAttributes' => [
                'title' => $product['name'],
                'description' => $product['description'],
                'brand' => $product['brand'],
                'link' => $product['link'],
                'imageLink' => $product['imageLink'],
                'additionalImageLinks' => $product['additionalImageLinks'] ?? [],
                'price' => [
                    'amountMicros' => (string) ((int) $product['price']['value'] * 1_000_000),
                    'currencyCode' => $product['price']['currency'],
                ],
                'availability' => $product['availability'],
                'condition' => $product['condition'],
                'googleProductCategory' => $product['googleProductCategory'],
            ],
        ];

        if (isset($product['gtin'])) {
            $productInput['productAttributes']['gtins'] = [$product['gtin']];
        } else {
            $productInput['productAttributes']['identifierExists'] = false;
        }
        return $productInput;
    }


    private function pushOnQueue($attributes)
    {
        PushProductToGoogleShopping::dispatch($attributes, $this)
            ->delay(now()->addSeconds(5));
    }
}

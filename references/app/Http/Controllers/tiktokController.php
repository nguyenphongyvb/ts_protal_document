<?php

namespace App\Http\Controllers;

use App\Api\Tiktok\TiktokEditProduct;
use App\Api\Tiktok\TiktokSycProduct;
use App\Api\Tiktok\TiktokUploadProductImage;
use App\Jobs\Tiktok\PushProductToTikTokJob;
use App\Models\ProductImageModel;
use App\Models\ProductInventoryModel;
use App\Models\ProductLv3Model;
use App\Models\ProductModel;
use App\Models\ProductPriceModel;
use App\Models\ProductUnitModel;
use App\Models\Tiktok\tiktokProductImageModel;
use App\Models\Tiktok\tiktokProductModel;
use App\Models\Tiktok\TiktokSyncWithLv3CategoryModel;
use App\Services\Tiktok\PushImageTiktokService;
use App\Services\Tiktok\ValidateProductInfomation;
use Illuminate\Support\Facades\Log;
use stdClass;

class tiktokController extends Controller
{
    public $pushImageToTiktokService;
    public $postProductImage;
    public $postproductAPI;
    public $checkValueProductTiktok;

    public function __construct()
    {
        $this->pushImageToTiktokService = new PushImageTiktokService();
        $this->postProductImage = new TiktokUploadProductImage();
        $this->postproductAPI = new TiktokSycProduct();
        $this->checkValueProductTiktok = new ValidateProductInfomation();
    }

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
    public function checkProductIntiktok() {}
    public function testCreateNewProduct()
    {
        $response = '{
            "code": 0,
            "data": {
                "product_id": "1731652173489341703",
                "skus": [
                {
                    "id": "1731652215719822599",
                    "sales_attributes": [],
                    "seller_sku": "ADT27"
                }
                ],
                "warnings": []
            },
            "message": "Success",
            "request_id": "202506120233566C7FE7B2A812D31356DB"
            }';

        $responseDecode = json_decode($response);
        $this->createNewtiktokProduct($responseDecode);
    }
    public function editProductinfo()
    {
        $product = ProductModel::where('code_kiotviet', 'ADT27')->first();
        $requireInfo = $this->prepareRequireInfo($product);
        $isProductFit = $this->checkValueProductTiktok->checkAllInfo($requireInfo);
        $infoMapped = null;
        if ($isProductFit) {
            $infoMapped = $this->mappingDataforEditProduct($requireInfo);
        }
        $productinfo = new stdClass();
        $productinfo->productId = 1731652173489341703;
        $productinfo->productinfo = $infoMapped;
        $productedit = new TiktokEditProduct($productinfo);
        $response = $productedit->tiktokEditProduct(json_encode($productinfo->productinfo));
        Log::info($response);
        return $response;
    }

    public function addQueueJob($id_kiotviet)
    {
        $this->pushImageToTiktokService->uploadImage($id_kiotviet);
    }
    function pushProductToTiktok($product)
    {
        $productPost = json_encode($product);
        $postProduct = new TiktokSycProduct();
        $response  = $postProduct->tiktokProduct($productPost);
        $responseDecode = json_decode($response);
        $this->createNewtiktokProduct($responseDecode);
        return $response;
    }
    public function pushListProductToTiktok()
    {
        $products = $this->push1lsynccategoryProduct();
        foreach ($products as $product) {
            $this->pushProductToTiktok($product);
            Log::channel("tiktok")->info("đã đẩy lên tiktok " . $product['skus'][0]['seller_sku']);
        }
    }
    function push1lsynccategoryProduct()
    {
        $products = ProductModel::where('update_kiotviet', '!=', 'outofdate')->get();
        $arrayProductSyncPerday = [];
        foreach ($products as $product) {
            $requireInfo = $this->prepareRequireInfo($product);
            $isProductFit = $this->checkValueProductTiktok->checkAllInfo($requireInfo);
            if ($isProductFit) {
                $infoMapped = $this->mappingData($requireInfo);
                $arrayProductSyncPerday[] = $infoMapped;
            } else {
                continue;
            }
            if (count($arrayProductSyncPerday) == 300) {
                break;
            }
        }
        return $arrayProductSyncPerday;
    }
    function push1EditProduct()
    {
        $products = ProductModel::where('update_kiotviet', '!=', 'outofdate')->get();
        $arrayProductSyncPerday = [];
        foreach ($products as $product) {
            $requireInfo = $this->prepareRequireInfo($product);
            $isProductFit = $this->checkValueProductTiktok->checkAllInfo($requireInfo);
            if ($isProductFit) {
                $infoMapped = $this->mappingDataforEditProduct($requireInfo);
                $arrayProductSyncPerday[] = $infoMapped;
            } else {
                continue;
            }
            if (count($arrayProductSyncPerday) == 10) {
                break;
            }
        }
        return $arrayProductSyncPerday;
    }
    function mappingData($requireInfoArray)
    {
        $data = [
            'save_mode' => $requireInfoArray['save_mode'],
            "description" => $requireInfoArray['description'],
            "category_id" => $requireInfoArray['category_id'],
            'brand_id' => $requireInfoArray['brand_id'],
            "main_images" => $requireInfoArray['main_images'],
            "skus" => $requireInfoArray['skus'],
            "title" => $requireInfoArray['title'],
            'is_cod_allowed' => true,
            'certifications' => [],
            'package_dimensions' => null,
            'product_attributes' => [],
            "package_weight" => $requireInfoArray['package_weight'],
            'video' => null,
            'external_product_id' => "",
            'delivery_option_ids' => [],
            'size_chart' => null,
            'primary_combined_product_id' => null,
            'is_not_for_sale' => null,
            'category_version' => null,
            'manufacturer_ids' => [],
            'responsible_person_ids' => [],
            'listing_platforms' => [],
            'shipping_insurance_requirement' => null,
            'minimum_order_quantity' => null,
            'is_pre_owned' => null,
            'idempotency_key' => null,
        ];
        return $data;
    }

    function prepareRequireInfo($product)
    {
        $saveMode = "LISTING";
        $productlv3 = ProductLv3Model::where('id_kiotviet', $product->id_kiotviet_lv3)->first();
        $categorySync = TiktokSyncWithLv3CategoryModel::where('product_lv3_id', $productlv3->id)->first();
        if (!$categorySync) {
            $categoryId = null;
        } else {
            $categoryId = (string) $categorySync->tiktok_lv3_id;
        }
        if (!$product->description) {
            $description = null;
        } else {
            $description = strstr($product->description, 'Giá', true) ?: $product->description;
        }
        $mainImages = tiktokProductImageModel::where('id_kiotviet', $product->id_kiotviet)->get()->pluck('uri');
        $mainUriImage = [];
        foreach ($mainImages as $mainImage) {
            $mainUriImage[] = ["uri" => $mainImage];
        }
        $priceModel = ProductPriceModel::where('id_kiotviet_product', $product->id_kiotviet)->where('id_kiotviet_book', 7401)->first();
        if (!$priceModel) {
            $price = null;
        } else {
            $price = (string) (int) $priceModel->price;
        }
        $inventory = ProductInventoryModel::where('id_kiotviet_product', $product->id_kiotviet)->first();
        $quantity = (int) $inventory->on_hand;
        $unitModel = ProductUnitModel::where('id_kiotviet_product', $product->id_kiotviet)->first();
        $title = $product->title . " (" . $unitModel->unit . ")";
        $package_weight = [
            "value" => (string) (int) $unitModel->weight,
            "unit" => 'GRAM'
        ];
        $skus = [
            [
                "inventory" => [
                    [
                        "warehouse_id" => "7398004382724802310",
                        "quantity" => $quantity
                    ]
                ],
                "price" => [
                    "amount" => $price,
                    "currency" => "VND"
                ],
                "seller_sku" => $product->code_kiotviet,
            ]
        ];

        $requireInfoArray = [
            'save_mode' => $saveMode,
            "description" => $description,
            "category_id" => $categoryId,
            'brand_id' => "0",
            "main_images" => $mainUriImage,
            "skus" => $skus,
            "title" => $title,
            "package_weight" => $package_weight
        ];
        return $requireInfoArray;
    }
    function mappingDataforEditProduct($requireInfoArray)
    {
        $data = [
            "description" => $requireInfoArray['description'],
            "category_id" => $requireInfoArray['category_id'],
            'brand_id' => $requireInfoArray['brand_id'],
            "main_images" => $requireInfoArray['main_images'],
            "skus" => $requireInfoArray['skus'],
            "title" => $requireInfoArray['title'],
            'is_cod_allowed' => true,
            'certifications' => [],
            "package_weight" => $requireInfoArray['package_weight'],
            'product_attributes' => [],
            'size_chart' => null,
            'package_dimensions' => null,
            'external_product_id' => "",
            'delivery_option_ids' => [],
            'video' => null,
            'category_version' => null,
            'manufacturer_ids' => [],
            'responsible_person_ids' => [],
            'listing_platforms' => [],
            'shipping_insurance_requirement' => null,
            'is_pre_owned' => null,
            'minimum_order_quantity' => null,
        ];
        return $data;
    }
    function createNewtiktokProduct($response)
    {
        try {
            $productTiktok = new tiktokProductModel();
            $productTiktok->id_product_tiktok = $response->data->product_id;
            $productTiktok->sku = $response->data->skus[0]->seller_sku;
            $productTiktok->status = "update";
            $productTiktok->save();
        } catch (\Throwable $th) {
            Log::channel('tik-tok')->info("wrong create product tiktok" . json_encode($response));
        }
    }
}

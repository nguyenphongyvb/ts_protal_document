<?php

namespace App\Services\Product;

use App\Contracts\Repositories\ProductRepoContract;
use App\Repositories\ProductRepo;
use App\Repositories\Traits\RatingStarList;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Log;


use App\Contracts\Product\ProductDetailServiceContract;
use App\Models\TaxProductsModel;

class ProductDetailService implements ProductDetailServiceContract
{
    use RatingStarList;
    private ProductRepoContract $productRepo;

    public function __construct()
    {
        $this->productRepo = new ProductRepo();
    }

    public function getBunchOfProduct($slug, $isWholesaler = false)
    {
        return $this->productRepo->getBunchOfProduct($slug, $isWholesaler);
    }

    public function getBunchOfAnyProduct($slug, $isWholesaler = false)
    {
        return $this->productRepo->getBunchOfAnyProduct($slug, $isWholesaler);
    }

    public function getBunchOfProductData(&$product)
    {
        $activedProduct = [];
        $attributeSuperKeys = [];
        $attributeData = [];
        $unitData = [];
        $unitSuperKeyValues = [];
        $productData = [];

        $activedProduct["id"] = $product->id_kiotviet;
        $activedProduct["masterUnitId"] = ($product->id_master_unit) ? $product->id_master_unit : $product->id_kiotviet;
        $activedProduct["unit"] = $product->unit->unit;

        foreach ($product->attributes as $attribute) {
            $idKiotviet = $attribute->id_kiotviet_product;
            $code = md5($attribute->name);
            $attributeSuperKeys[] = [
                "code" => $code,
                "name" => $attribute->name,
                "values" => [$attribute->value]
            ];
            if (!$product->id_master_unit) {
                $attributeData[$idKiotviet][$code] = $attribute->value;
            }
            $activedProduct["attributes"][$code] = $attribute->value;
        }

        $unitData[$activedProduct["masterUnitId"]][$product->unit->id_kiotviet_product] = $product->unit->unit;
        $productData[] = $this->getProductData($product);
        $activedProduct["indexDataItem"] = 0;

        foreach ($product->dependentProducts as &$childProduct) {
            $preAttrActivedProduct = [];
            $preAttrActivedSuperKeys = [];
            foreach ($childProduct->attributes as $attribute) {
                $idKiotviet = $attribute->id_kiotviet_product;
                $code = md5($attribute->name);
                $name = $attribute->name;
                $value = $attribute->value;
                if (
                    json_encode($preAttrActivedProduct) === json_encode($preAttrActivedSuperKeys) &&
                    !$childProduct->id_master_unit
                ) {
                    foreach ($attributeSuperKeys as $index => $attributeSuperKey) {
                        if (
                            $attributeSuperKey['name'] === $name &&
                            !in_array($value, $attributeSuperKey['values'])
                        ) {
                            $attributeSuperKeys[$index]['values'][] = $value;
                        }
                    }
                }
                if (isset($activedProduct["attributes"][$code])) {
                    $preAttrActivedProduct[] = $activedProduct["attributes"][$code];
                }
                $preAttrActivedSuperKeys[] = $value;

                if (!$childProduct->id_master_unit) {
                    $attributeData[$idKiotviet][$code] = $attribute->value;
                }
            }

            $masterUnit = ($childProduct->id_master_unit) ? $childProduct->id_master_unit : $childProduct->id_kiotviet;
            $unitData[$masterUnit][$childProduct->unit->id_kiotviet_product] = $childProduct->unit->unit;
            $productData[] = $this->getProductData($childProduct);
        }
        foreach ($unitData[$activedProduct["masterUnitId"]] as $unitName) {
            $unitSuperKeyValues[] = $unitName;
        }
        return compact("activedProduct", "attributeSuperKeys", "attributeData", "unitData", "unitSuperKeyValues", "productData");
    }

    private function getProductData(&$product)
    {
        return [
            'id' => $product->id,
            'title' => $product->title,
            'id_kiotviet' => $product->id_kiotviet,
            'activeInvetories' => $product->activeInvetories,
            'images' => $product->images,
            'price' => (isset($product->prices[0]->price)) ? $product->prices[0]->price : null,
            'unit' => (isset($product->unit->unit)) ? $product->unit->unit : null
        ];
    }

    public function getMasterProductSlug(string $slug)
    {
        return $this->productRepo->getMasterProductSlug($slug);
    }

    public function setMinMaxPrice(&$product, $isWholesaler = false)
    {
        $bunchOfProducts = $this->getBunchOfProduct($product->slug, $isWholesaler);
        $bunchOfProductsData = $this->getBunchOfProductData($bunchOfProducts);
        $prices = array_column($bunchOfProductsData['productData'], 'price');
        $product->maxPrice = max($prices);
        $product->minPrice = min($prices);
    }
    public function getPageProduct($page, $numberItems, $idKiotvietGroup = [], $isWholesaler = false)
    {

        $products = $this->productRepo->getPageProduct($page, $numberItems, $idKiotvietGroup);
        foreach ($products as &$product) {
            $product->totalProduct = 0;
            if (isset($product->inventories) && is_array($product->inventories) && count($product->inventories) > 0) {
                $product->totalProduct = $product->inventories[0]->on_hand;
            }
            $product->starItemList = $this->getRatingStarList($product->averagePoint);
            $this->setMinMaxPrice($product, $isWholesaler);
        }
        return $products;
    }

    public function getSearchPageProduct($productsIds, $isWholesaler = false)
    {
        $products = $this->productRepo->getSearchPageProduct($productsIds, $isWholesaler);

        foreach ($products as &$product) {
            $product->starItemList = $this->getRatingStarList($product->averagePoint);
            $this->setMinMaxPrice($product, $isWholesaler);
        }
        return $products;
    }
    public function getTaxProduct($tax_code)
    {
        $tax_product = TaxProductsModel::where("tax_code", $tax_code)->first();
        return $tax_product;
    }
}

<?php

namespace App\Services\PriceCustom;

use App\Models\ProductModel;

class CustomPriceService
{
    public function getListProductPriceCustomToexport($productGroupID = null, $groupLevel = 0)
    {
        $products = ProductModel::where("update_kiotviet", "!=", "outofdate")
            ->where('status', 1)
            ->with([
                'invetories' => function ($q) {
                    $q->select('id_kiotviet_product', 'cost');
                },
                'activeEditCustomPrices',
                'attributes',
                'unit',
                'productLv1',
                'productLv2',
                'productLv3'
            ]);

        if ($productGroupID && $groupLevel == 3) {
            $products = $products->where('id_kiotviet_lv3', $productGroupID);
        } elseif ($productGroupID && $groupLevel == 2) {
            $products = $products->where('id_kiotviet_lv2', $productGroupID);
            $products = $products->orderBy('id_kiotviet_lv3', 'DESC');
        } elseif ($productGroupID && $groupLevel == 1) {
            $products = $products->where('id_kiotviet_lv1', $productGroupID);
            $products = $products->orderBy('id_kiotviet_lv2', 'DESC');
            $products = $products->orderBy('id_kiotviet_lv3', 'DESC');
        } else {
            $products = $products->orderBy('id_kiotviet_lv1', 'DESC');
            $products = $products->orderBy('id_kiotviet_lv2', 'DESC');
            $products = $products->orderBy('id_kiotviet_lv3', 'DESC');
        }
        $products = $products->orderBy('title')
            ->get();
        $productExport = [];
        foreach ($products as $product) {
            $productExport[] = $this->buildProductExportData($product);
        }
        return $productExport;
    }

    private function buildProductExportData($product)
    {
        $attributeToTexts = $this->getAttributesProduct($product);
        $textAttribute = '';
        foreach ($attributeToTexts as $attribute) {
            $textAttribute .= ' ' . $attribute['value'];
        }
        $inventory = $product->invetories->first();
        $firstCustomPrice = $product->activeEditCustomPrices->first();
        $productAddExcel = [
            'sku' => $product->code_kiotviet,
            'name' => $product->title . $textAttribute,
            'kiot_capital_price' => ($inventory && $inventory->cost) ? $inventory->cost : '0',
            'kiot_update_price' => ($firstCustomPrice && $firstCustomPrice->update_price) ? $firstCustomPrice->update_price : '0',
            'product_lv1_name' => $product->productLv1 ? $product->productLv1->title : '',
            'product_lv2_name' => $product->productLv2 ? $product->productLv2->title : '',
            'product_lv3_name' => $product->productLv3 ? $product->productLv3->title : '',
            'unit' => $this->getUnitProduct($product),
            'activeEditCustomPrices' => [],
        ];
        foreach ($product->activeEditCustomPrices as $customPrice) {
            $productAddExcel['activeEditCustomPrices'][] = [
                'id_kiotviet_book' => $customPrice->id_kiotviet_book,
                'price_type' => $customPrice->price_type ? '1' : '0',
                'price_value' => $customPrice->price_value ?? '0',
            ];
        }
        return $productAddExcel;
    }

    private function getAttributesProduct($product)
    {
        $attributes = [];
        if (isset($product->attributes)) {
            foreach ($product->attributes as $attribute) {
                $attributes[] = [
                    'name' => $attribute['name'],
                    'value' => $attribute['value'],
                ];
            }
        }
        return $attributes;
    }

    private function getUnitProduct($product)
    {
        return $product->unit->unit;
    }
}

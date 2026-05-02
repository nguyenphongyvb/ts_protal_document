<?php

namespace App\Services\KiotViet;

use Illuminate\Support\Facades\Log;

use Illuminate\Support\Facades\Storage;
use App\Services\KiotViet\SlugTrait;
use App\Services\KiotViet\ConfigTrait;
use App\Models\ProductUnitModel;
use App\Models\ProductInventoryModel;



class KiotVietStockService
{
    use SlugTrait;
    use ConfigTrait;
    const MAIN_BRANCH_ID = 11354;
    const MAIN_BRANCH_NAME = 'Hóc Môn - Đông Thạnh - Gò Vấp-Hiệp Thành';

    public function saveNewStock($inventory)
    {
        $productInventory = ProductInventoryModel::where('id_kiotviet_product', $inventory['productId'])
            ->where('branch_id', $inventory['branchId'])
            ->first();
        if (!$productInventory) {
            $productInventory = new ProductInventoryModel;
            $productInventory->id_kiotviet_product = $inventory['productId'];
            $productInventory->branch_id = $inventory['branchId'];
            $productInventory->update_kiotviet = "new";
        } else {
            $productInventory->update_kiotviet = "update";
        }

        $productInventory->branch_name = $inventory['branchName'];
        $productInventory->cost = $inventory['cost'];
        $productInventory->on_hand = $inventory['onHand'];
        $productInventory->reserved = $inventory['reserved'];
        $productInventory->actual_reserved = $inventory['actualReserved'];
        $productInventory->min_quantity = $inventory['minQuantity'];
        $productInventory->max_quantity = $inventory['maxQuantity'];
        $productInventory->status = $inventory['isActive'];

        $productInventory->save();
    }
    public function getUnitProductInventory($productKiot)
    {
        if (!isset($productKiot['masterUnitId'])) {
            return $productKiot["inventories"];
        }
        if (isset($productKiot["inventories"]) && count($productKiot["inventories"]) > 1) {
            $existCost = false;
            foreach ($productKiot["inventories"] as $inventory) {
                if (
                    $inventory['branchId'] == self::MAIN_BRANCH_ID
                    && $inventory['cost'] != 0
                ) {
                    $existCost = true;
                    break;
                }
            }
            if ($existCost) {
                return $productKiot["inventories"];
            }
        }
        usleep(20 * 1000);
        $childUnitProductId = $productKiot["id"];
        $masterUnitKiotId = $productKiot["masterUnitId"];
        $inventories = [];

        $defaultInventory = [
            'productId' => $childUnitProductId,
            'branchId' => self::MAIN_BRANCH_ID,
            'branchName' => self::MAIN_BRANCH_NAME,
            'cost' => 0,
            'onHand' => 0,
            'reserved' => 0,
            'actualReserved' => 0,
            'minQuantity' => 0,
            'maxQuantity' => 0,
            'isActive' => 1,
            'onOrder' => 0,
        ];
        $convertRatio =  ProductUnitModel::where('id_kiotviet_product', $childUnitProductId)->value('conversion_value');
        $baseRatio = ProductUnitModel::where('id_kiotviet_product', $masterUnitKiotId)->value('conversion_value');
        $masterInventories = ProductInventoryModel::where('id_kiotviet_product', $masterUnitKiotId)->get();
        if ($masterInventories->isEmpty() || !$convertRatio || !$baseRatio) {
            $inventories[] = $defaultInventory;
        } else {
            foreach ($masterInventories as $masterInvetory) {
                $baseCost = $masterInvetory->cost;
                $baseHandOn = $masterInvetory->on_hand;

                $convertCost = $this->calCostUnitProduct($baseCost, $baseRatio, $convertRatio);
                $convertHandOn = $this->calHandOnUnitProduct($baseHandOn, $baseRatio, $convertRatio);

                $inventories[] = [
                    'productId' => $childUnitProductId,
                    'branchId' => $masterInvetory->branch_id,
                    'branchName' => $masterInvetory->branch_name,
                    'cost' => $convertCost,
                    'onHand' => $convertHandOn,
                    'reserved' => 0,
                    'actualReserved' => 0,
                    'minQuantity' => 0,
                    'maxQuantity' => 0,
                    'isActive' => 1,
                    'onOrder' => 0,
                ];
            }
        }
        return $inventories;
    }

    private function calCostUnitProduct($baseCost, $baseRatio, $convertRatio): float
    {
        $baseCost = (float) $baseCost;
        $baseRatio = (float) $baseRatio;
        $convertRatio = (float) $convertRatio;
        return ($baseCost * $convertRatio) / $baseRatio;
    }
    private function calHandOnUnitProduct($baseHandOn, $baseRatio, $convertRatio): float
    {
        $baseHandOn = (float) $baseHandOn;
        $baseRatio = (float) $baseRatio;
        $convertRatio = (float) $convertRatio;
        return ($baseHandOn * $baseRatio) / $convertRatio;
    }
}

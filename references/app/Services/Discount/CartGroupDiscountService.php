<?php

namespace App\Services\Discount;

use App\Contracts\Discount\GroupDiscountServiceContract;
use App\Models\DiscountGroupModel;
use App\Models\DiscountModel;
use App\Models\ProductLv3Model;

class CartGroupDiscountService implements GroupDiscountServiceContract
{
    public function getDiscountConfig()
    {
        $discounts =  DiscountModel::where('type', 'group')->where('status', 'active')->get();
        return $discounts;
    }
    public function getDiscountGroup($price, $idProductLv3)
    {
        if ($this->getDiscountConfig()) {
            $discountsgroup = $this->getDiscountConfig();
            foreach ($discountsgroup as $item) {
                $productDiscountLv3Id = $this->getProductlv3Id($item->id);
                $productLv3 = ProductLv3Model::where('id_kiotviet', $idProductLv3)->first();
                if ($productDiscountLv3Id->product_lv3_id == $productLv3->id) {
                    if ($item->value_type == "value") {
                        return $item->value;
                    } elseif ($item->value_type == "rate") {
                        return $item->value / 100 * $price;
                    }
                }
            }
            return 0;
        }
    }
    private function getProductlv3Id($discountId)
    {
        $productLv3Id =  DiscountGroupModel::where('discount_id', $discountId)->first();
        return $productLv3Id;
    }
}

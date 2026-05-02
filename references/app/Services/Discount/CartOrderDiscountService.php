<?php

namespace App\Services\Discount;

use App\Contracts\Discount\OrderDiscountServiceContract;
use App\Models\DiscountModel;

class CartOrderDiscountService implements OrderDiscountServiceContract
{

    public function __construct()
    {
    }
    public function getDiscountConfig()
    {
        $discounts =  DiscountModel::where('type', 'order')->where('status', 'active')->orderBy('condition', 'desc')->get();
        return $discounts;
    }
    public function getDiscountOrder($total_amount)
    {
        if ($this->getDiscountConfig()) {
            foreach ($this->getDiscountConfig() as $item) {
                if ($total_amount >= $item->condition) {
                    if ( $item->value_type == "rate") {
                        return $total_amount * ( $item->value) / 100;
                    } else {
                        return  $item->value;
                    }
                }
            }
            return 0;
        }
    }
}

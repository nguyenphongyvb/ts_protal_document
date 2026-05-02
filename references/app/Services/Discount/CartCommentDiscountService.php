<?php

namespace App\Services\Discount;

use App\Contracts\Discount\CommentDiscountServiceContract;
use App\Models\DiscountModel;

class CartCommentDiscountService implements CommentDiscountServiceContract
{

    public function __construct()
    {
        
    }
    public function getDiscountConfig(){
       $discounts =  DiscountModel::where('type','comment')->where('status','active')->first();
        return $discounts;
    }
    public function calDiscountItem($price){
        if($this->getDiscountConfig()){
            if($this->getDiscountConfig()->value_type == "rate"){
                return $price* ($this->getDiscountConfig()->value)/100;
            }else{
                return $this->getDiscountConfig()->value;   
            }
        }
        return 0.0;
    }
}

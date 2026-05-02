<?php
 
 namespace App\Contracts\Discount;
 interface GroupDiscountServiceContract{
    public function getDiscountConfig();
    public function getDiscountGroup($price, $idProductLv3);
 }
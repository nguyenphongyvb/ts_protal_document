<?php
 
 namespace App\Contracts\Discount;
 interface OrderDiscountServiceContract{
    public function getDiscountConfig();
    public function getDiscountOrder($total_amount);
 }
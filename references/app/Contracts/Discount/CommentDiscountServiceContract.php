<?php
 
 namespace App\Contracts\Discount;
 interface CommentDiscountServiceContract{
    public function getDiscountConfig();
    public function calDiscountItem($price);
 }
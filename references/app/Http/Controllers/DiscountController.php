<?php

namespace App\Http\Controllers;

use App\Models\CommentDiscountModel;
use App\Models\OrderTransactionDetailModel;
use App\Models\UserModel;
use App\Services\Discount\CartOrderDiscountService;

class DiscountController extends Controller
{
    private CartOrderDiscountService $cartorderDiscount;
    public function __construct()
    {
        $this->cartorderDiscount = new CartOrderDiscountService();
    }
    public function testModel()
    {
        $bangA = CommentDiscountModel::find(1);
        $selectedColumns = $bangA->orderTransactionDetails;
        dd($selectedColumns);
    }
    public function testGetProductlv3(){
        $transactiondetailtest = OrderTransactionDetailModel::first();
        dd($transactiondetailtest);
    }
    public function testRepoGetValue(){
    //    $discountOrder = $this->cartorderDiscount->getDiscountConfig();
       $discountOrder = $this->cartorderDiscount->getDiscountOrder(100000000);
       dd($discountOrder);
    }
}

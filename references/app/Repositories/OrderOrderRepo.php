<?php

namespace App\Repositories;

use App\Contracts\Discount\GroupDiscountServiceContract;
use App\Contracts\Discount\OrderDiscountServiceContract;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Models\ProductModel;
use Illuminate\Support\Facades\DB;
use App\Repositories\BaseRepo;
use App\Services\Discount\CartGroupDiscountService;
use App\Services\Discount\CartOrderDiscountService;
use Illuminate\Support\Facades\Log;

class OrderOrderRepo extends BaseRepo implements OrderOrderRepoContract
{
    private OrderDiscountServiceContract  $CartOrderDiscountService;
    private  GroupDiscountServiceContract $GroupDiscountService;

    public function getModel()
    {
        $this->CartOrderDiscountService =  new CartOrderDiscountService();
        $this->GroupDiscountService =  new CartGroupDiscountService();
        return \App\Models\OrderCartModel::class;
    }

    public function getCart($userId)
    {
        $cartItems = $this->model::select(DB::raw('SUM(qty) as total_qty'))
            ->where('id_user', $userId)
            ->first();

        $cart = new \stdClass();
        $cart->totalItems = $cartItems->total_qty;

        return $cart;
    }
    public function getFullInfoCart($userId)
    {
        $cartItems = $this->model::select(DB::raw('SUM(qty) as total_qty'))
            ->where('id_user', $userId)
            ->first();

        $cartDetails = $this->model::where('id_user', $userId)
            ->get();
        $totalAmount = 0;
        $totalWeight = 0;
        $totalDiscountComment = 0;
        $totalDiscountGroups=0;
        foreach ($cartDetails as $itemKey => $item) {
            $cartDetails[$itemKey]->info = ProductModel::getFullDetailsProductById($item->id_product);
            $cartDetails[$itemKey]->info->priceProduct = $cartDetails[$itemKey]->info->targetedPrice * $item->qty;
            $totalAmount += $cartDetails[$itemKey]->info->priceProduct;
            $totalWeight += $cartDetails[$itemKey]->info->units['default']->weight * $item->qty;
            $totalDiscountComment += ($cartDetails[$itemKey]->item_discount);
            $totalDiscountGroups += $this->GroupDiscountService->getDiscountGroup(
                $cartDetails[$itemKey]->info->targetedPrice,
                $cartDetails[$itemKey]->info->id_kiotviet_lv3);
        }
        $cart = new \stdClass();
        $cart->totalItems = $cartItems->total_qty;
        $cart->totalProducts = $cartDetails->count();
        $cart->totalAmount = $totalAmount;
        $cart->totalWeight = $totalWeight;
        $cart->totalDiscountComment = $totalDiscountComment;
        $cart->discountOrder = $this->CartOrderDiscountService->getDiscountOrder($cart->totalAmount - $cart->totalDiscountComment);
        $cart->totalDiscountGroups = $totalDiscountGroups;
        $cart->details = $cartDetails;
        return $cart;
    }

    public function deleteCart($userId)
    {
        $cartItems = $this->model::where('id_user', $userId)
            ->delete();

        return $cartItems;
    }
}

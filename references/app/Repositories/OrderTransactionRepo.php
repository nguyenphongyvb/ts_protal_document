<?php

namespace App\Repositories;

use App\Contracts\Repositories\OrderTransactionRepoContract;
use App\Models\OrderTransactionDetailModel;
use App\Models\OrderTransactionStateModel;
use App\Models\ProductModel;
use App\Repositories\BaseRepo;
use Illuminate\Support\Facades\DB;

class OrderTransactionRepo extends BaseRepo implements OrderTransactionRepoContract
{
    public function getModel()
    {
        return \App\Models\OrderTransactionModel::class;
    }
    public function getFullInfoTransactions($userId)
    {

        $transactions = $this->model::with('details', 'states', 'deliveryUnit')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        return $transactions;
    }

    public function getFullInfoTransaction($id)
    {
        $model = \App\Models\OrderTransactionModel::class;
        $transaction = $this->model::where('id', $id)
            ->first();
        $transaction->state = OrderTransactionStateModel::where('id_transaction', $transaction->id)
            ->orderBy('created_at', 'desc')
            ->first();
        $transactionItems = OrderTransactionDetailModel::select(DB::raw('SUM(qty) as total_qty'))
            ->where('id_transaction', $transaction->id)
            ->first();

        $transactionDetails = OrderTransactionDetailModel::where('id_transaction', $transaction->id)
            ->get();

        $totalAmount = 0;
        $totalWeight = 0;
        foreach ($transactionDetails as $itemKey => $item) {
            $transactionDetails[$itemKey]->info = ProductModel::getFullDetailsProductById($item->id_product);

            $totalAmount += ($transactionDetails[$itemKey]->price * $item->qty);
            $totalWeight += ($transactionDetails[$itemKey]->info->units['default']->weight * $item->qty);
        }


        $transaction->order = new \stdClass();
        $transaction->order->totalItems = $transactionItems->total_qty;
        $transaction->order->totalProducts = $transactionDetails->count();
        $transaction->totalAmount = $totalAmount;
        $transaction->totalWeight = $totalWeight;
        $transaction->order->details = $transactionDetails;
        return $transaction;
    }
}

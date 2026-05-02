<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderTransactionDetailModel extends Model
{
    protected $table = "order_transaction_details";
    public $timestamps = true;


    public function commentDiscounts()
    {
        return $this->hasMany(CommentDiscountModel::class, array('transaction_id', 'product_id'), array('id_transaction', 'id_product'));
    }
}

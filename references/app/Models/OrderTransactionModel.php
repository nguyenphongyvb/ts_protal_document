<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class OrderTransactionModel extends Model
{
    protected $table = "order_transactions";
    public $timestamps = true;

    function details(){
        return $this->hasMany(OrderTransactionDetailModel::class,"id_transaction","id");
    }
    function states(){
        return $this->hasMany(OrderTransactionStateModel::class,"id_transaction","id")
                    ->orderBy('created_at','desc');
    }
    public function deliveryUnit() {
        return $this->belongsTo(DeliveryModel::class, 'delivery_unit_code', 'code');
    }
}

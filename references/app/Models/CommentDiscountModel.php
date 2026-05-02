<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommentDiscountModel extends Model
{
    use HasFactory;
    protected $table = 'comment_discounts';
    public $timestamps = true;

    function user()
    {
        return $this->belongsTo(UserModel::class, 'user_id', 'id');
    }

    function orderTransactionDetail()
    {
        return $this->belongsTo(OrderTransactionDetailModel::class, 'transaction_id', 'id_transaction')
            ->where('id_product', '=', $this->product_id);
    }
}

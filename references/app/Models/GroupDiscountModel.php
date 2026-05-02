<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GroupDiscountModel extends Model
{
    use HasFactory;
    protected $table = 'group_discounts';
    public $timestamps = true;

    function discountGroup(){
        return $this->belongsTo(DiscountGroupModel::class, 'product_lv3_id', 'product_lv3_id');
    }
}

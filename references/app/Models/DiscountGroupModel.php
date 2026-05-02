<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscountGroupModel extends Model
{
    use HasFactory;
    protected $table = 'discount_groups';
    public $timestamps = true;

    function discount(){
        return $this->belongsTo(DiscountModel::class, 'discount_id', 'id');
    }
    function product_lv3(){
        return $this->belongsTo(ProductLv3Model::class, 'product_lv3_id', 'id');
    }
    function groupDiscounts(){
        return $this->hasMany(GroupDiscountModel::class, 'product_lv3_id', 'product_lv3_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscountModel extends Model
{
    use HasFactory;
    protected $table = 'discounts';
    public $timestamps = true;
    // protected $fillable = ['name'];

    function discountGroups(){
        return $this->hasMany(DiscountGroupModel::class, 'discount_id', 'id');
    }
}

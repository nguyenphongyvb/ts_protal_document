<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxProductsModel extends Model
{
    protected $table = "tax";
    public $timestamps = true;

    public function products()
    {
        return $this->hasMany(ProductModel::class, 'tax_product_code', 'tax_code');
    }
}

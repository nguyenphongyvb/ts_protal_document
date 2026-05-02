<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductPriceEditModel extends Model
{
    use HasFactory;
    protected $table = "custom_price";
    public $timestamps = true;
    protected $fillable = [
        'update_price',
        'price_type',
        'price_value',
        'price_unit',
    ];

    public function priceBook()
    {
        return $this->belongsTo(PriceBookModel::class, 'id_kiotviet_book', 'id_kiotviet_book');
    }
    public function product()
    {
        return $this->belongsTo(ProductModel::class, 'id_kiotviet', 'id_kiotviet_product');
    }
}

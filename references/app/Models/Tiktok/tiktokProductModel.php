<?php

namespace App\Models\Tiktok;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tiktokProductModel extends Model
{
    use HasFactory;

    protected $table = 'tiktok_products';

    protected $fillable = [
        'sku',
        'id_product_tiktok',
        'status',
        'created_at',
        'updated_at'
    ];
}

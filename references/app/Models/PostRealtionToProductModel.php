<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostRealtionToProductModel extends Model
{
    use HasFactory;

    protected $table = "post_relation_product";
    public $timestamps = true;
}

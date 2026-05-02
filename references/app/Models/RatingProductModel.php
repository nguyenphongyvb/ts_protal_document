<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RatingProductModel extends Model
{
    protected $table = "rating_products";
    public $timestamps = true;

    public function user(){
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

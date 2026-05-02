<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserModel extends Model
{
    protected $table = "users";
    public $timestamps = true;

    function commentDiscounts(){
        return $this->hasMany(CommentDiscountModel::class, 'user_id', 'id');
    }
}

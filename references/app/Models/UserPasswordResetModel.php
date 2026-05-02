<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserPasswordResetModel extends Model
{
    protected $table = "user_password_resets";
    public $timestamps = true;
}
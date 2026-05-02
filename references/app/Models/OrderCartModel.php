<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;


class OrderCartModel extends Model
{
    protected $table = "order_carts";
    public $timestamps = true;
}

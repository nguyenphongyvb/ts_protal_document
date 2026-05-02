<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceBookModel extends Model
{
    use HasFactory;
    protected $table = 'price_books';
    public $timestamps = true;

}

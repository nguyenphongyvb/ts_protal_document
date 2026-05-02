<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GiaoHangNhanhMapCityModel extends Model
{
    use HasFactory;
    protected $table = 'ghn_map_national_code_cities';
    public $timestamps = true;

    public function nationCity()
    {
        return $this->hasOne(AddressCityModel::class, 'code', 'national_code');
    }
}

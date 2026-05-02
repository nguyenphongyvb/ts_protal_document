<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GiaoHangNhanhMapDistrictModel extends Model
{
    use HasFactory;
    protected $table = 'ghn_map_national_code_districts';
    public $timestamps = true;

    public function nationDistrict()
    {
        return $this->hasOne(AddressDictrictModel::class, 'code', 'national_district_code');
    }
}

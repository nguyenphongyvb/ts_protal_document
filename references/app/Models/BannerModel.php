<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BannerModel extends Model
{
    protected $table = "banners";
    public $timestamps = true;

    static function getActivedBanners(){
        $banners = self::where('status',1)
                         ->get()->sortBy('no');
        return $banners;
    }

}

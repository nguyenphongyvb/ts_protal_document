<?php

namespace App\Models\Tiktok;

use Illuminate\Database\Eloquent\Model;

class TiktokSyncWithLv3CategoryModel extends Model
{
    protected $table = "tiktok_sync_with_group_lv3s";
    public $timestamps = true;
    protected $fillable = [
        'product_lv3_id',
        'tiktok_lv1_id',
        'tiktok_lv2_id',
        'tiktok_lv3_id',
    ];
}

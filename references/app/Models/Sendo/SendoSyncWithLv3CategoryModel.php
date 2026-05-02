<?php

namespace App\Models\Sendo;

use Illuminate\Database\Eloquent\Model;

class SendoSyncWithLv3CategoryModel extends Model
{
    protected $table = "sendo_sync_with_group_lv3s";
    public $timestamps = true;
    protected $fillable = [
        'product_lv3_id',
        'sendo_lv2_id',
        'sendo_lv3_id',
        'sendo_lv4_id',
    ];
}

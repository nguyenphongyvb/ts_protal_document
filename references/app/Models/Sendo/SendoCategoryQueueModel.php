<?php

namespace App\Models\Sendo;

use Illuminate\Database\Eloquent\Model;

class SendoCategoryQueueModel extends Model
{
    protected $table = "sendo_category_queue";
    public $timestamps = true;
    protected $fillable = ['sendo_id', 'last_sync_date', 'status'];
}

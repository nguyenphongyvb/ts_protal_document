<?php

namespace App\Models\Sendo;

use Illuminate\Database\Eloquent\Model;

class SendoAttributeModel extends Model
{
    protected $table = "sendo_attributes";
    public $timestamps = true;
    protected $fillable = [
        'sendo_id',
        'sendo_category_id',
        'control_type',
        'name',
        'is_required',
        'is_checkout'
    ];

}

<?php

namespace App\Models\Sendo;

use Illuminate\Database\Eloquent\Model;

class SendoAttributeValueModel extends Model
{
    protected $table = "sendo_attribute_values";
    public $timestamps = true;
    protected $fillable = [
        'sendo_id',
        'sendo_attribute_id',
        'value',
        'is_selected'
    ];
}

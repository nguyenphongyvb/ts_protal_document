<?php

namespace App\Models\Sendo;

use Illuminate\Database\Eloquent\Model;

class SendoCategoryModel extends Model
{
    protected $table = "sendo_categories";
    public $timestamps = true;
    protected $fillable = [
        'sendo_id',
        'name',
        'parent_id',
        'level',
        'is_config_variant',
        'is_self_shipping',
        'is_product_type',
    ];

    public function children()
    {
        return $this->hasMany(SendoCategoryModel::class, 'parent_id')
                    ->orderBy("name","asc");

    }
    

}

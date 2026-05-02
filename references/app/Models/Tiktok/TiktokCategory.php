<?php

namespace App\Models\Tiktok;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TiktokCategory extends Model
{
    use HasFactory;

    protected $table = 'tiktokcategories';

    protected $fillable = [
        'id',
        'is_leaf',
        'local_display_name',
        'parent_id',
        'status',
        'level',
    ];


    protected $casts = [
        'status' => 'array',
    ];
    public function children()
    {
        return $this->hasMany(TiktokCategory::class, 'parent_id')
                    ->orderBy("local_display_name","asc");

    }
}

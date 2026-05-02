<?php

namespace App\Models\Tiktok;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class tiktokProductImageModel extends Model
{
    use HasFactory;

    protected $table = 'tiktok_images';

    protected $fillable = [
        'id',
        'id_kiotviet',
        'uri',
        'url',
        'width',
        'height',
        'use_case',
        'created_at',
        'updated_at'
    ];

    protected $casts = [
        'width' => 'integer',
        'height' => 'integer',
    ];
}

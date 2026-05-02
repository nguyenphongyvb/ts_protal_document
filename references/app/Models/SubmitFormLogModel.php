<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubmitFormLogModel extends Model
{
    use HasFactory;
    protected $table = 'submit_form_logs';
    public $timestamps = true;
}

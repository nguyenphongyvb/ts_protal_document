<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubmitFormRestrictionModel extends Model
{
    use HasFactory;
    protected $table = 'submit_form_restrictions';
    public $timestamps = true;
}

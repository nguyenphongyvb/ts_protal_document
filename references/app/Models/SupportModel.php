<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportModel extends Model
{
    protected $table = "supports";
    public $timestamps = true;

    public static function getHierarchMenuInfo($level){
        $firstChildlevel = $level-1;
        return self::select("id","title","image","slug","created_at","updated_at")
                    ->where("status",1)
                    ->orderBy("no","desc")
                    ->get();
    }
}

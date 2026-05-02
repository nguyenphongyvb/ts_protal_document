<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostLv1Model extends Model
{
    protected $table = "post_lv1s";
    public $timestamps = true;

    public function childrenMenuInfo(){
        return $this->hasMany(PostModel::class,"id_post_lv1","id")
                    ->select("id","title","image","slug","id_post_lv1","created_at","updated_at")
                    ->where("status",1)
                    ->orderBy("no","desc");
    }

    public static function getHierarchMenuInfo($level){
        $firstChildlevel = $level-1;
        return self::with(implode(".",array_fill(0,$firstChildlevel,'childrenMenuInfo')))
                    ->select("id","title","image","slug","created_at","updated_at")
                    ->where("status",1)
                    ->orderBy("no","desc")
                    ->get();
    }

}

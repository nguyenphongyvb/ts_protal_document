<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecruitmentModel extends Model
{
    protected $table = "recruitments";
    public $timestamps = true;

    /**
     * get items of page
    */
    static function getPageArticle($page, $numberItems, $idGroupLv1 = array()){

        $skip = ($page - 1) * $numberItems;
        $articles = self::select("*")
                    ->skip($skip)
                    ->limit($numberItems);
        if($idGroupLv1)
            $articles =  $articles->where($idGroupLv1['col'],$idGroupLv1['value']);

        $articles =  $articles->where("status",1)
                              ->orderBy('no')
                              ->get();

        return $articles;
    }

    public static function getHierarchMenuInfo($level){
        $firstChildlevel = $level-1;
        return self::select("id","title","image","slug","created_at","updated_at")
                    ->where("status",1)
                    ->orderBy("no","desc")
                    ->get();
    }
}

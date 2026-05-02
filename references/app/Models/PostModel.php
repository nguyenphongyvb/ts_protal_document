<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostModel extends Model
{
    protected $table = "posts";
    public $timestamps = true;

    function articleLv1(){
        return $this->belongsTo(PostLv1Model::class, 'id_post_lv1', 'id');
    }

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
                              ->orderBy('created_at','desc')
                              ->get();

        return $articles;
    }
}

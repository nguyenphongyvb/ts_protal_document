<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductLv2Model extends Model
{
    protected $table = "product_lv2s";
    public $timestamps = true;

    public function productLv1(){
        return $this->belongsTo(ProductLv1Model::class, 'id_kiotviet_lv1', 'id_kiotviet');
    }

    public function activedMasterProducts(){
        return $this->hasMany(ProductModel::class,'id_kiotviet_lv2','id_kiotviet')
                    ->where('status',1)
                    ->where("allow_sale",1)
                    ->where("update_kiotviet","!=","outofdate")
                    ->whereNull("id_master_product")
                    ->whereHas(
                        "productLv1", function($query){
                            $query->where('status',1);
                            $query->where('update_kiotviet', '!=', "outofdate");
                        }
                    )
                    ->whereHas(
                        "productLv2", function($query){
                            $query->where('status',1);
                            $query->where('update_kiotviet', '!=', "outofdate");
                        }
                    )
                    ->whereHas(
                        "productLv3", function($query){
                            $query->where('status',1);
                            $query->where('update_kiotviet', '!=', "outofdate");
                        }
                    )
                    ->withCount('ratings as totalRating')
                    ->withAvg('ratings as averagePoint', 'point');
    }

    public function childrenHierarchyItems(){
        return $this->hasMany(ProductLv3Model::class,"id_kiotviet_lv2","id_kiotviet")
                    ->select("id","title","image","slug","id_kiotviet","id_kiotviet_lv2","created_at","updated_at")
                    ->where("status",1)
                    ->where("update_kiotviet","!=","outofdate")
                    ->orderBy("no","desc");
    }

    public function childrenQuoteInfo(){
        return $this->hasMany(ProductLv3Model::class,"id_kiotviet_lv2","id_kiotviet")
                    ->select("id","title","id_kiotviet","id_kiotviet_lv2")
                    ->where("status",1)
                    ->where("update_kiotviet","!=","outofdate")
                    ->orderBy("no","desc")
                    ->orderBy("title","asc");
    }
}

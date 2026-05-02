<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Sendo\SendoSyncWithLv3CategoryModel;

class ProductLv3Model extends Model
{
    protected $table = "product_lv3s";
    public $timestamps = true;

    function productLv1(){
        return $this->belongsTo(ProductLv1Model::class, 'id_kiotviet_lv1', 'id_kiotviet');
    }

    function productLv2(){
        return $this->belongsTo(ProductLv2Model::class, 'id_kiotviet_lv2', 'id_kiotviet');
    }

    public function childrenHierarchyItems(){
        return $this->hasMany(ProductModel::class,"id_kiotviet_lv3","id_kiotviet")
                    ->select("id","title","image","slug","id_kiotviet","id_kiotviet_lv2","id_kiotviet_lv3","created_at","updated_at")
                    ->where("id_master_product", null)
                    ->where("status",1)
                    ->where("allow_sale",1)
                    ->where("update_kiotviet","!=","outofdate")
                    ->orderBy("no","desc")
                    ->orderBy("title","asc");
    }

    public function childrenQuoteInfo(){
        return $this->hasMany(ProductModel::class,"id_kiotviet_lv3","id_kiotviet")
                    ->select("id","title","id_kiotviet","id_kiotviet_lv3")
                    ->where("status",1)
                    ->where("allow_sale",1)
                    ->where("update_kiotviet","!=","outofdate")
                    ->where(function ($query){
                        $query->whereColumn('id_master_product', 'id_master_unit')
                              ->orWhere("id_master_product", null);
                    })
                    ->orderBy("title","asc")
                    ->orderBy("id_master_unit","desc");
    }
    public function childrenQuoteInfoForRetailerFullProduct(){
        return $this->hasMany(ProductModel::class,"id_kiotviet_lv3","id_kiotviet")
                    ->select("id","title","id_kiotviet","id_kiotviet_lv3")
                    ->where("status",1)
                    ->where("allow_sale",1)
                    ->where("update_kiotviet","!=","outofdate")
                    ->orderBy("title","asc")
                    ->orderBy("id_master_unit","desc");
    }

    public function sendoSyncCategoryLv4(){
        return $this->belongsTo(SendoSyncWithLv3CategoryModel::class, 'id', 'product_lv3_id');
    }

    function discountGroups(){
        return $this->hasMany(DiscountGroupModel::class, 'product_lv3_id', 'id');
    }

}

<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\ProductLv1RepoContract;

class ProductLv1Repo extends BaseRepo implements ProductLv1RepoContract
{
    public function getModel(){
        return \App\Models\ProductLv1Model::class;
    }

    public function getRandomMasterProductsOfProductLv1s(int $numberProductItems = 6){
        $categoriesProducts = $this->model
            ->whereHas("activedMasterProducts")
            ->orderBy('no', 'desc')
            ->get()
            ->each(function($productLv1) use ($numberProductItems) {
                $productLv1->load([
                    'activedMasterProducts' => function($query) use ($numberProductItems) {
                        $query->with('dependentAttributeProducts');
                        $query->orderBy("no", "desc");
                        $query->limit($numberProductItems);
                    }
                ]);
            });
        return $categoriesProducts;
    }

    public function getHierarchyProducts(int $level = 3, $categoryId = null){
        $hierarchProductInfo =  $this->model
                                    ->select("id","title","image","slug","id_kiotviet","created_at","updated_at")
                                    ->where("status",1)
                                    ->where("update_kiotviet","!=","outofdate");
        switch($level){
            case 2:
                $hierarchProductInfo = $hierarchProductInfo->with("childrenHierarchyItems");
                break;
            case 3:
                $hierarchProductInfo = $hierarchProductInfo->with("childrenHierarchyItems.childrenHierarchyItems");
                break;
            case 4:
                $hierarchProductInfo = $hierarchProductInfo
                    ->with("childrenHierarchyItems.childrenHierarchyItems.childrenHierarchyItems");
                break;
            default:
                break;
        }

        if($categoryId){
            $hierarchProductInfo =  $hierarchProductInfo->where("id", $categoryId);
        }

        $hierarchProductInfo =  $hierarchProductInfo->orderBy("no","desc")
                                                ->orderBy("title","asc")
                                                ->get();

        return $hierarchProductInfo;
    }

    public function getQuoteHierarchyProducts(int $level = 3, $categoryId = null){
        $hierarchProductInfo =  $this->model
                                    ->select("id","title","image","slug","id_kiotviet")
                                    ->where("status",1)
                                    ->where("update_kiotviet","!=","outofdate");
        switch($level){
            case 2:
                $hierarchProductInfo = $hierarchProductInfo->with("childrenQuoteInfo");
                break;
            case 3:
                $hierarchProductInfo = $hierarchProductInfo->with("childrenQuoteInfo.childrenQuoteInfo");
                break;
            case 4:
                $hierarchProductInfo = $hierarchProductInfo
                    ->with("childrenQuoteInfo.childrenQuoteInfo.childrenQuoteInfo");
                break;
            default:
                break;
        }
        if($categoryId){
            $hierarchProductInfo =  $hierarchProductInfo->where("id", $categoryId);
        }

        $hierarchProductInfo =  $hierarchProductInfo->orderBy("no","desc")
                                                ->orderBy("title","asc")
                                                ->get();

        return $hierarchProductInfo;
    }

    public function getQuoteHierarchyProductsForRetailerFullProducts(int $level = 3, $categoryId = null){
        $hierarchProductInfo =  $this->model
                                    ->select("id","title","image","slug","id_kiotviet")
                                    ->where("status",1)
                                    ->where("update_kiotviet","!=","outofdate");
        switch($level){
            case 2:
                $hierarchProductInfo = $hierarchProductInfo->with("childrenQuoteInfo");
                break;
            case 3:
                $hierarchProductInfo = $hierarchProductInfo->with("childrenQuoteInfo.childrenQuoteInfo");
                break;
            case 4:
                $hierarchProductInfo = $hierarchProductInfo
                    ->with("childrenQuoteInfo.childrenQuoteInfo.childrenQuoteInfoForRetailerFullProduct");
                break;
            default:
                break;
        }
        if($categoryId){
            $hierarchProductInfo =  $hierarchProductInfo->where("id", $categoryId);
        }

        $hierarchProductInfo =  $hierarchProductInfo->orderBy("no","desc")
                                                ->orderBy("title","asc")
                                                ->get();

        return $hierarchProductInfo;
    }

    public function getActivedProductLv1($value, $fieldName = 'slug'){
        return $this->model
                    ->where($fieldName,$value)
                    ->where('status',1)
                    ->where("update_kiotviet","!=","outofdate")
                    ->first();
    }
}

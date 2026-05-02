<?php

namespace App\Services\KiotViet;

use Illuminate\Support\Facades\Log;

use App\Models\ProductLv1Model;
use App\Models\ProductLv2Model;
use App\Models\ProductLv3Model;

use App\Services\KiotViet\SlugTrait;
use App\Services\KiotViet\ConfigTrait;


use App\Contracts\KiotViet\KiotVietSyncCategoryServiceConstract;
use App\Api\KiotViet\KiotProductCategory;
use Illuminate\Support\Carbon;

class KiotVietSyncCategoryService implements KiotVietSyncCategoryServiceConstract
{
    use SlugTrait;
    use ConfigTrait;
    

    public function syncAllCategories(){
        try {
        $kiotProduct = new KiotProductCategory;
        $allCategories = $kiotProduct->getAllItems(0,100);

        foreach($allCategories['data'] as $lv1){

            $this->updateLv1Category($lv1);
            if($lv1['hasChild']){

                usort($lv1['children'], function($a,$b){
                    return strcmp(strtolower($a["categoryName"]), strtolower($b["categoryName"]));
                });

                foreach($lv1['children'] as $lv2){

                    $this->updateLv2Category($lv2, $lv1['categoryId']);
                    if($lv2['hasChild']){

                        usort($lv2['children'], function($a,$b){
                            return strcmp(strtolower($a["categoryName"]), strtolower($b["categoryName"]));
                        });

                        foreach($lv2['children'] as $lv3){
                            $this->updateLv3Category($lv3, $lv1['categoryId'], $lv2['categoryId']);
                        }
                    }
                }
            }
        }

        $this->setOption(
            'kiot_last_modify_datetime_category',
            $allCategories['timestamp'],
            'last modify datetime kiot category'
        );
        } catch (\Exception $e) {
            Log::channel("kiotviet_bug")->info("syncAllCategories");
            Log::channel("kiotviet_bug")->info(print_r($e,1));
        }
        return true;
    }

    public function syncModifiedCategories(){
        try {
        $time =  $this->getOption('kiot_last_modify_datetime_category');

        $kiotProductCategory = new KiotProductCategory;
        $allCategories = $kiotProductCategory->getAllModifedItem($time, 0, 100);
        // removed IDs
        if(count($allCategories['removedIds'])){
            $this->removeCategories($allCategories['removedIds']);
        }
        //LV1
        foreach($allCategories['data'] as $key => $lv1){
            if(!isset($lv1['parentId'])){
                $this->updateLv1Category($lv1);
            }
        }
        //LV2
        foreach($allCategories['data'] as $key => $lv2){
            if(isset($lv2['parentId'])){
                $productLv1 = ProductLv1Model::where('id_kiotviet',$lv2['parentId'])->first();
                if($productLv1){
                    $this->updateLv2Category($lv2, $lv2['parentId']);
                }
            }
        }
        //Lv3
        foreach($allCategories['data'] as $lv3){
            if(isset($lv3['parentId'])){
                $productLv2 = ProductLv2Model::where('id_kiotviet',$lv3['parentId'])->first();
                if($productLv2){
                    $lv3['grandparentId'] = $productLv2->productLv1->id_kiotviet;
                    $this->updateLv3Category($lv3, $lv3['grandparentId'], $lv3['parentId']);
                }
            }
        }

        $this->setOption(
            'kiot_last_modify_datetime_category',
            $allCategories['timestamp'],
            'last modify datetime kiot category'
        );
        } catch (\Exception $e) {
            Log::channel("kiotviet_bug")->info("syncModifiedCategories");
            Log::channel("kiotviet_bug")->info(print_r($e,1));
        }
        return true;
    }

    private function removeCategories($categoryIDs){
        $data = [
            "update_kiotviet" => "outofdate"
        ];
        ProductLv1Model::WhereIn('id_kiotviet',$categoryIDs)->update($data);
        ProductLv2Model::WhereIn('id_kiotviet',$categoryIDs)->update($data);
        ProductLv3Model::WhereIn('id_kiotviet',$categoryIDs)->update($data);

    }

    private function updateLv1Category(&$lv1Category){
        $create = false;
        $productLv1 = ProductLv1Model::where('id_kiotviet',$lv1Category['categoryId'])
                                        ->first();
        if(!$productLv1){
            $create = true;
            $productLv1 = new ProductLv1Model;
            $productLv1->id_kiotviet = $lv1Category['categoryId'];
            $productLv1->update_kiotviet = "new";
        }
        else{
            $productLv1->update_kiotviet = "update";
        }

        $productLv1->title = $lv1Category['categoryName'];
        if($create){
            $productLv1->slug = $this->changelink($productLv1->title);
            $check = 1;
            $slug = $productLv1->slug;
            while($check > 0){
                $check = ProductLv1Model::where('slug',$slug)->count();
                if($check>0){
                    $slug = $productLv1->slug.'-'.rand(100,999);
                }
                else{
                    $productLv1->slug = $slug;
                }
            }

            $productLv1->status = 1;
        }

        $productLv1->save();
    }
    private function updateLv2Category(&$lv2Category, $lv1CategoryId){
        $create = false;
        $productLv2 = ProductLv2Model::where('id_kiotviet',$lv2Category['categoryId'])
                                    ->first();
        if(!$productLv2){
            $create = true;
            $productLv2 = new ProductLv2Model;
            $productLv2->id_kiotviet = $lv2Category['categoryId'];
            $productLv2->update_kiotviet = "new";
        }
        else{
            $productLv2->update_kiotviet = "update";
        }

        $productLv2->title = $lv2Category['categoryName'];

        if($create){
            $productLv2->slug = $this->changelink($productLv2->title);
            //check
            $check = 1;
            $slug = $productLv2->slug;
            while($check > 0){
                $check = ProductLv2Model::where('slug',$slug)->count();
                if($check>0){
                    $slug = $productLv2->slug.'-'.rand(100,999);
                }
                else{
                    $productLv2->slug = $slug;
                }
            }

            $productLv2->status = 1;
        }
        $productLv2->id_kiotviet_lv1 = $lv1CategoryId;
        $productLv2->save();
    }
    private function updateLv3Category(&$lv3Category, $lv1CategoryId, $lv2CategoryId){
        $create = false;
        $productLv3 = ProductLv3Model::where('id_kiotviet',$lv3Category['categoryId'])
                                    ->first();
        if(!$productLv3){
            $create = true;
            $productLv3 = new ProductLv3Model;
            $productLv3->id_kiotviet = $lv3Category['categoryId'];
            $productLv3->update_kiotviet = "new";
        }
        else{
            $productLv3->update_kiotviet = "update";
        }

        $productLv3->title = $lv3Category['categoryName'];
        if($create){
            $productLv3->slug = $this->changelink($productLv3->title);
            $check = 1;
            $slug = $productLv3->slug;
            while($check > 0){
                $check = ProductLv3Model::where('slug',$slug)->count();
                if($check>0){
                    $slug = $productLv3->slug.'-'.rand(100,999);
                }
                else{
                    $productLv3->slug = $slug;
                }
            }
            $productLv3->status = 1;

        }
        $productLv3->id_kiotviet_lv1 = $lv1CategoryId;
        $productLv3->id_kiotviet_lv2 = $lv2CategoryId;
        $productLv3->save();
    }

    public function removeOutOfDateItems(){
        $targetDate = Carbon::now()->subMonths(3)->toDateTimeString();
        ProductLv1Model::
            where("update_kiotviet","outofdate")
            ->where('updated_at', '<', $targetDate)
            ->delete();
        ProductLv2Model::
            where("update_kiotviet","outofdate")
            ->where('updated_at', '<', $targetDate)
            ->delete();
        ProductLv3Model::
            where("update_kiotviet","outofdate")
            ->where('updated_at', '<', $targetDate)
            ->delete();
    }
}


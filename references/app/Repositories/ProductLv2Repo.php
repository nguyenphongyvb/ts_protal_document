<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\ProductLv2RepoContract;

use App\Repositories\Traits\RatingStarList;

class ProductLv2Repo extends BaseRepo implements ProductLv2RepoContract
{
    use RatingStarList;

    public function getModel(){
        return \App\Models\ProductLv2Model::class;
    }

    public function getActivedProductLv2($value, $fieldName = 'slug'){
        return $this->model
                    ->where($fieldName,$value)
                    ->where('status',1)
                    ->where("update_kiotviet","!=","outofdate")
                    ->whereHas(
                        "productLv1", function($query){
                            $query->where('status',1);
                            $query->where('update_kiotviet', '!=', "outofdate");
                        }
                    )
                    ->first();
    }

    public function getRandomMasterProducts($id, int $numberProductItems = 20){
        $productLv2 = $this->model
            ->where('id', $id)
            ->with([
                'activedMasterProducts' => function($query) use ($numberProductItems) {
                    $query->inRandomOrder()
                    ->limit($numberProductItems);
                }
            ])
            ->first();

        foreach($productLv2->activedMasterProducts as &$product){
            $product->starItemList = $this->getRatingStarList($product->averagePoint);
        }
        return $productLv2->activedMasterProducts;
    }
}

<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\ProductLv3RepoContract;

class ProductLv3Repo extends BaseRepo implements ProductLv3RepoContract
{
    public function getModel(){
        return \App\Models\ProductLv3Model::class;
    }

    public function getActivedProductLv3($value, $fieldName = 'slug'){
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
                    ->whereHas(
                        "productLv2", function($query){
                            $query->where('status',1);
                            $query->where('update_kiotviet', '!=', "outofdate");
                        }
                    )
                    ->first();
    }
}

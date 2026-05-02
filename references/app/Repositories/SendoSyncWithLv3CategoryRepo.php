<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\SendoSyncWithLv3CategoryRepoContract;


class SendoSyncWithLv3CategoryRepo extends BaseRepo implements SendoSyncWithLv3CategoryRepoContract
{
    public function getModel(){
        return \App\Models\Sendo\SendoSyncWithLv3CategoryModel::class;
    }

    public function findByGroupLv3Id(int $groupLv3Id){
        return $this->model->where('product_lv3_id', $groupLv3Id)->first();
    }
}

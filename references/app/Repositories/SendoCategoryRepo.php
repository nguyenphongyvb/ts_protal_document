<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\SendoCategoryRepoContract;


class SendoCategoryRepo extends BaseRepo implements SendoCategoryRepoContract
{
    public function getModel(){
        return \App\Models\Sendo\SendoCategoryModel::class;
    }

    public function findBySendoId(int $sendoId){
        return $this->model->where('sendo_id', $sendoId)->first();
    }
}

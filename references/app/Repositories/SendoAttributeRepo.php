<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\SendoAttributeRepoContract;

class SendoAttributeRepo extends BaseRepo implements SendoAttributeRepoContract
{
    public function getModel(){
        return \App\Models\Sendo\SendoAttributeModel::class;
    }
    public function findBySendoId(int $sendoId){
        return $this->model->where('sendo_id', $sendoId)->first();
    }

}

<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\SendoAttributeValueRepoContract;

class SendoAttributeValueRepo extends BaseRepo implements SendoAttributeValueRepoContract
{
    public function getModel(){
        return \App\Models\Sendo\SendoAttributeValueModel::class;
    }
    public function findBySendoId(int $sendoId){
        return $this->model->where('sendo_id', $sendoId)->first();
    }

}

<?php

namespace App\Repositories;

use App\Repositories\BaseRepo;
use App\Contracts\Repositories\SendoCategoryQueueRepoContract;

class SendoCategoryQueueRepo extends BaseRepo implements SendoCategoryQueueRepoContract
{
    public function getModel(){
        return \App\Models\Sendo\SendoCategoryQueueModel::class;
    }

    public function getBulkOfPendingItems(int $limitItems)
    {
        return $this->model
                    ->select("*")
                    ->where("status","pending")
                    ->skip(0)
                    ->limit($limitItems)
                    ->get();
    }

    public function findBySendoId(int $sendoId){
        return $this->model->where('sendo_id', $sendoId)->first();
    }

    public function getAllItems()
    {
        return $this->model
                    ->select("id")
                    ->get();
    }

}

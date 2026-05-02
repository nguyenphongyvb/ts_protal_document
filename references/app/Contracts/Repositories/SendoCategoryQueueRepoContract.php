<?php

namespace App\Contracts\Repositories;

interface SendoCategoryQueueRepoContract{
    public function getModel();
    public function getBulkOfPendingItems(int $limitItems);
    public function findBySendoId(int $sendoId);
    public function getAllItems();
}


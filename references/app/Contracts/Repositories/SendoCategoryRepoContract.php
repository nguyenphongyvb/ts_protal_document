<?php

namespace App\Contracts\Repositories;

interface SendoCategoryRepoContract{
    public function getModel();
    public function findBySendoId(int $sendoId);


    
}


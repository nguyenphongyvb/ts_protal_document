<?php

namespace App\Contracts\Repositories;

interface SendoAttributeValueRepoContract{
    public function getModel();
    public function findBySendoId(int $sendoId);

}


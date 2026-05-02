<?php

namespace App\Contracts\Repositories;

interface SendoAttributeRepoContract{
    public function getModel();
    public function findBySendoId(int $sendoId);
}


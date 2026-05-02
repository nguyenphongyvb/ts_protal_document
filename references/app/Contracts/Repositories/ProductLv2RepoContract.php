<?php

namespace App\Contracts\Repositories;

interface ProductLv2RepoContract{
    public function getModel();
    public function getActivedProductLv2(string $value, string $fieldName = 'slug');
    public function getRandomMasterProducts(int $id, int $numberProductItems = 30);
}


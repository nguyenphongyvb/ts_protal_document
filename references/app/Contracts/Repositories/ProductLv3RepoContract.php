<?php

namespace App\Contracts\Repositories;

interface ProductLv3RepoContract{
    public function getModel();
    public function getActivedProductLv3(string $value, string $fieldName = 'slug');
}


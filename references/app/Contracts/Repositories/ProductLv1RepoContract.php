<?php

namespace App\Contracts\Repositories;

interface ProductLv1RepoContract{
    public function getModel();
    public function getRandomMasterProductsOfProductLv1s(int $numberProductItems);
    public function getHierarchyProducts(int $level, $categoryId = null);
    public function getQuoteHierarchyProducts(int $level = 3, $categoryId = null);
    public function getQuoteHierarchyProductsForRetailerFullProducts(int $level = 3, $categoryId = null);
    public function getActivedProductLv1(string $value, string $fieldName = 'slug');
}


<?php

namespace App\Contracts\Repositories;

interface ProductRepoContract{
    public function getModel();
    public function getNumberActivedMasterProduct($level = null, $categoryID = null);
    public function getPageProduct($page, $numberItems, $idKiotviet = []);
    public function getActivedMasterProduct($value, $fieldName = 'id');
    public function getSearchPageProduct($page);
    public function getNumberActivedMasterProductForCheckSeacrch($selectFields);
    public function getGoogleActivedMasterProducts($targetedDatetime, $round, $numberItems, $isWholesaler = false);
    public function getSendoActivedMasterProductIds($targetedDatetime, $round, $numberItems);
    public function getBunchOfProduct($slug, $isWholesaler=false);
    public function getBunchOfAnyProduct($slug, $isWholesaler=false);
    public function getBunchOfProductWithExchange($id, $idKiotvietBook);
    public function getActiveMainUnitProducts();
    public function getMasterProductSlug($slug);
}


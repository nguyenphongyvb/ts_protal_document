<?php

    namespace App\Contracts\Product;

    interface ProductDetailServiceContract{
        public function getBunchOfProduct($slug, $isWholesaler=false);
        public function getBunchOfAnyProduct($slug, $isWholesaler=false);
        public function getBunchOfProductData(&$product);
        public function getMasterProductSlug(string $slug);
        public function setMinMaxPrice(&$product, $isWholesaler = false);
        public function getPageProduct($page, $numberItems, $idKiotvietGroup = [], $isWholesaler = false);
        public function getSearchPageProduct($productsIds, $isWholesaler = false);
    }

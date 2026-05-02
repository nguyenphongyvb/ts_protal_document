<?php

    namespace App\Contracts\Product;

    interface ProductLv1ServiceContract{
        public function getRandomMasterProductsOfProductLv1s(int $numberProductItems = 6, $isWholesaler=false);
    }

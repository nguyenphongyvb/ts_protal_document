<?php

    namespace App\Contracts\Product;

    interface ProductLv2ServiceContract{
        public function getRandomMasterProducts($id, int $numberProductItems = 20, $isWholesaler=false);
    }

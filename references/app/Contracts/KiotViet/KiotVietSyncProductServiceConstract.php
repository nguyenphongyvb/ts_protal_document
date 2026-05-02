<?php

    namespace App\Contracts\KiotViet;

    interface KiotVietSyncProductServiceConstract{
        public function syncProduct($productInfo);
        public function removeProduct($productKiotId);
        public function getProducts($kiotProductId);
        public function syncAllProducts();
        public function syncModifiedProducts();
        public function pushProductToKiotViet($productKiotId, $data);
    }

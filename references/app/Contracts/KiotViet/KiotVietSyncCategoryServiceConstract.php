<?php

    namespace App\Contracts\KiotViet;

    interface KiotVietSyncCategoryServiceConstract{
        public function syncModifiedCategories();
        public function syncAllCategories();

        
    }

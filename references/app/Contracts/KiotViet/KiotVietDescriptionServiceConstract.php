<?php

    namespace App\Contracts\KiotViet;

    interface KiotVietDescriptionServiceConstract{
        public function pushProductDescriptionInfo($productKiotId, $description);
        public function fixedUpdateDescription();
    }

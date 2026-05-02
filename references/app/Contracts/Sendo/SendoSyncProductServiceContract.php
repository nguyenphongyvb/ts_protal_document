<?php

    namespace App\Contracts\Sendo;

    interface SendoSyncProductServiceContract{
        public function pushProductToSendo();
        public function jpgCreate();
        public function pushBuiltProductToSendo($productAttributes);
        public function getSendoProductId($SKU);
    }

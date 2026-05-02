<?php

    namespace App\Contracts\ThirdPartyExchanges;

    interface ThirdPartySyncDataConstract{
        public function setLastestProduct();
        public function update($attributes);
        public function getAllActivedProduct();
    }

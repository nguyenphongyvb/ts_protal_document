<?php

namespace App\Contracts\KiotViet;

interface KiotVietSyncProductPriceCustomServiceConstract
{
    public function pushProductPriceCustom(string $idKiotvietProduct, array $customPriceData);
}

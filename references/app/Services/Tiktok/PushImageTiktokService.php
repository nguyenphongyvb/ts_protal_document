<?php

namespace App\Services\Tiktok;

use App\Jobs\Tiktok\PushImageProductTikTokJob;
use App\Jobs\Tiktok\PushImageProductToTikTokJob;
use App\Models\ProductImageModel;
use App\Models\ProductModel;

class PushImageTiktokService
{

    public function buildDataPushImage($id_kiotviet)
    {
        $data[] = [
            'id' => $id_kiotviet,
            'images' => ProductImageModel::where('id_kiotviet_product', $id_kiotviet)->pluck('image')
        ];
        return $data;
    }
    public function uploadImage($id_kiotviet)
    {
        $data = $this->buildDataPushImage($id_kiotviet);
        PushImageProductTikTokJob::dispatch($data);
    }
}

<?php

namespace App\Services\KiotViet;

use App\Contracts\KiotViet\KiotVietDescriptionServiceConstract;
use App\Jobs\KiotViet\PushProductToKiot;

use Illuminate\Support\Facades\Log;

use App\Services\KiotViet\SlugTrait;
use App\Services\KiotViet\ConfigTrait;

class KiotVietDescriptionService implements KiotVietDescriptionServiceConstract
{
    use SlugTrait;
    use ConfigTrait;

    const DIRNAME = "kiotviet";
    public function pushProductDescriptionInfo($productKiotId, $description)
    {
            $data['description'] = $description;
            PushProductToKiot::dispatch($productKiotId, $data, new KiotVietSyncProductService())
                ->onQueue('default')
                ->delay(now()->addSeconds(1));
            Log::channel('kiotviet')->info($productKiotId." des ".$description);
    }
    public function fixedUpdateDescription(){
        
    }
}

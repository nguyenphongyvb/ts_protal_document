<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Contracts\KiotViet\KiotVietWebHookServiceContract;

class KiotWebHookManagementController extends Controller
{
    private KiotVietWebHookServiceContract $kiotVietWebHookService;
    public function __construct(
        KiotVietWebHookServiceContract $kiotVietWebHookService

    ) {
        $this->kiotVietWebHookService = $kiotVietWebHookService;
    }

    public function getWebHooks()
    {
        $webHooks = $this->kiotVietWebHookService->getWebHooks();
        return print_r($webHooks, 1);
    }
}

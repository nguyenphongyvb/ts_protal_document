<?php

namespace App\Console\Commands;

use App\Services\ViettelPost\ViettelPostgetDistrictService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ViettelPostCron extends Command
{

    private ViettelPostgetDistrictService $ViettelPostDistrictService;
    protected $signature = "ViettelPost:cron";
    protected $description = "Command description";
    public function __construct()
    {
        $this->ViettelPostDistrictService = new ViettelPostgetDistrictService();
        parent::__construct();
    }
    public function handle()
    {
        try {
            $data = $this->ViettelPostDistrictService->getAllDistrictProvinces();
            $this->ViettelPostDistrictService->saveDistrict($data);
            Log::info("Run syndistrict to database done");
        } catch (\Throwable $th) {
            Log::info("Run syndistrict to database fail");
        }
    }
}

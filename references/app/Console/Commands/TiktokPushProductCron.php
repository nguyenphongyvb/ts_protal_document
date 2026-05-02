<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Contracts\Sendo\SendoSyncProductServiceContract;
use App\Http\Controllers\tiktokController;
use Illuminate\Support\Facades\Log;


class TiktokPushProductCron extends Command
{
    protected $signature = 'tiktokPushProduct:cron';
    protected $description = 'Command description';
    protected $tiktokController;
    public function __construct() {
        parent::__construct();
        $this->tiktokController = new tiktokController();
    }
    public function handle() {
        Log::info('TiktokPushProductCron start');
        $this->tiktokController->pushListProductToTiktok();
        Log::info('TiktokPushProductCron end');
    }
}

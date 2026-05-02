<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Contracts\Sendo\SendoSyncCategoryServiceContract;
use Illuminate\Support\Facades\Log;


class SendoSyncCategoryCron extends Command
{
    private SendoSyncCategoryServiceContract $sendoSyncCategoryService;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sendoSyncCategory:cron';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(
        SendoSyncCategoryServiceContract $sendoSyncCategoryService
    )
    {
        parent::__construct();
        $this->sendoSyncCategoryService =  $sendoSyncCategoryService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        Log::channel('sendo')->info("Start Sync");
        $this->sendoSyncCategoryService->syncCategoryInformation();
        Log::channel('sendo')->info("End Sync");
    }
}

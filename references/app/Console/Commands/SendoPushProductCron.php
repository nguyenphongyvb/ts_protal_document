<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Contracts\Sendo\SendoSyncProductServiceContract;

use Illuminate\Support\Facades\Log;


class SendoPushProductCron extends Command
{
    private SendoSyncProductServiceContract $sendoSyncProductService;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sendoPushProduct:cron';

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
        SendoSyncProductServiceContract $sendoSyncProductService
    )
    {
        parent::__construct();
        $this->sendoSyncProductService =  $sendoSyncProductService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        Log::channel('sendo')->info("Start Push Product");
        $this->sendoSyncProductService->pushProductToSendo();
        Log::channel('sendo')->info("End Push Product");
    }
}

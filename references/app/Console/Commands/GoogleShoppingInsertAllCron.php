<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use Illuminate\Support\Facades\Log;
use App\Contracts\ThirdPartyExchanges\ThirdPartySyncDataConstract;



class GoogleShoppingInsertAllCron extends Command
{
    private ThirdPartySyncDataConstract $googleShoppingService;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'googleshoppinginsertall:cron';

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
    public function __construct(ThirdPartySyncDataConstract $googleShoppingService)
    {
        parent::__construct();
        $this->googleShoppingService = $googleShoppingService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        Log::channel('ggshoping')->info("Start Push All Product Google Shoping");
        $this->googleShoppingService->getAllActivedProduct();
        Log::channel('ggshoping')->info("End Push All Product Google Shoping");
    }
}

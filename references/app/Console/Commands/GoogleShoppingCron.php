<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Contracts\ThirdPartyExchanges\ThirdPartySyncDataConstract;
use Illuminate\Support\Facades\Log;


class GoogleShoppingCron extends Command
{
    private ThirdPartySyncDataConstract $googleShoppingService;


    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'googleshopping:cron';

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
        ThirdPartySyncDataConstract $googleShoppingService
    ) {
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
        Log::channel('ggshoping')->info("Start Push Google Shoping");
        $this->googleShoppingService->setLastestProduct(120);
        Log::channel('ggshoping')->info("End Push Google Shoping");
    }
}

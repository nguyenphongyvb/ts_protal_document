<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Contracts\KiotViet\KiotVietWebHookServiceContract;
class RegisterWebhookKiotVietCron extends Command
{
    private KiotVietWebHookServiceContract $kiotVietWebHookService;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'registerWebhookKiotViet:cron';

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
        KiotVietWebHookServiceContract $kiotVietWebHookService
    )
    {
        parent::__construct();
        $this->kiotVietWebHookService = $kiotVietWebHookService;

    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->kiotVietWebHookService->registerWebhook('branch.delete');
    }
}

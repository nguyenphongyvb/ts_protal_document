<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Contracts\KiotViet\KiotVietImageServiceConstract;
use Illuminate\Support\Facades\Log;


class FixedUpdateimageKiotVietCron extends Command
{
    private KiotVietImageServiceConstract $kiotVietImageService;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fixedUpdateimageKiotViet:cron';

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
        KiotVietImageServiceConstract $kiotVietImageService
    )
    {
        parent::__construct();
        $this->kiotVietImageService = $kiotVietImageService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        Log::channel('kiotviet')->info("start fixed upload image");
        $this->kiotVietImageService->fixedUpdateImages();
    }
}

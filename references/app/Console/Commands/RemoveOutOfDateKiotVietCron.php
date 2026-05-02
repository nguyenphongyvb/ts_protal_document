<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\KiotViet\KiotVietSyncProductService;
use App\Services\KiotViet\KiotVietSyncCategoryService;
class RemoveOutOfDateKiotVietCron extends Command
{
    private KiotVietSyncProductService $kiotVietSyncProduct;
    private KiotVietSyncCategoryService $kiotVietSyncCategory;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'removeOutOfDateKiotVietCron:cron';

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
        KiotVietSyncProductService $kiotVietSyncProduct,
        KiotVietSyncCategoryService $kiotVietSyncCategory
    )
    {
        parent::__construct();
        $this->kiotVietSyncProduct = $kiotVietSyncProduct;
        $this->kiotVietSyncCategory = $kiotVietSyncCategory;

    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->kiotVietSyncCategory->removeOutOfDateItems();
        $this->kiotVietSyncProduct->removeOutOfDateItems();
    }
}

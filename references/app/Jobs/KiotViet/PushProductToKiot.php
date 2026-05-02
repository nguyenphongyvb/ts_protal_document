<?php

namespace App\Jobs\KiotViet;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

use App\Contracts\KiotViet\KiotVietSyncProductServiceConstract;

class PushProductToKiot implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private string $productKiotId;
    private array $data = [];
    private KiotVietSyncProductServiceConstract $kiotVietService;


    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 60;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        $productKiotId,
        $data,
        KiotVietSyncProductServiceConstract $kiotVietService
        )
    {
        $this->productKiotId = $productKiotId;
        $this->data = $data;
        $this->kiotVietService = $kiotVietService;

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->kiotVietService->pushProductToKiotViet($this->productKiotId, $this->data);
    }
}

<?php

namespace App\Jobs\Command;

use App\Services\Command\copyImageToSkuFolderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class addQueueCopyImageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $copyImageService;
    protected $skus;
    public function __construct($skus)
    {
        //
        $this->skus = $skus;
        $this->copyImageService = new copyImageToSkuFolderService();
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->copyImageService->handlejob50sku($this->skus);
    }
}

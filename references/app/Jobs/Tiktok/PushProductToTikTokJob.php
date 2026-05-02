<?php

namespace App\Jobs\Tiktok;

use App\Http\Controllers\tiktokController;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PushProductToTikTokJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $timeout = 1200; //set thời gian là 20 phút
    public $tries = 2;
    protected $tiktokController;
    protected $product;
    // Constructor nhận $products
    public function __construct($product)
    {
        $this->product = $product;
        $this->tiktokController = new tiktokController();
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->tiktokController->pushProductToTiktok($this->product);
    }
}

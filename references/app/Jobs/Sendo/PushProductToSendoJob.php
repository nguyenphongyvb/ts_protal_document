<?php

namespace App\Jobs\Sendo;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

use App\Contracts\Sendo\SendoSyncProductServiceContract;
use App\Services\Sendo\SendoSyncProductService;

class PushProductToSendoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private SendoSyncProductServiceContract $sendoSyncProductService;
    private $productAttributes = [];


    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 300;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 2;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($productAttributes)
    {
        $this->productAttributes = $productAttributes;
        $this->sendoSyncProductService = new SendoSyncProductService();

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $result = $this->sendoSyncProductService->pushBuiltProductToSendo($this->productAttributes);
        if(isset($result['error'])){
            Log::channel("sendo")->info($this->productAttributes['name']);
            Log::channel("sendo")->info($this->productAttributes['weight']);
            Log::channel("sendo")->info($this->productAttributes['price']);
            Log::channel("sendo")->info($this->productAttributes['cat_4_id']);
            Log::channel("sendo")->info(print_r($result['error'], 1));
        }
    }
}

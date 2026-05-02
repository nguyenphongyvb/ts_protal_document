<?php

namespace App\Jobs\GoogleShopping;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

use App\Contracts\ThirdPartyExchanges\ThirdPartySyncDataConstract;




class PushProductToGoogleShopping implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private $productAttributes = [];
    private $googleShoppingService;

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
    public function __construct(
        $productAttributes,
        ThirdPartySyncDataConstract $googleShoppingService
        )
    {
        $this->productAttributes = $productAttributes;
        $this->googleShoppingService = $googleShoppingService;

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->googleShoppingService->update($this->productAttributes);
    }
}

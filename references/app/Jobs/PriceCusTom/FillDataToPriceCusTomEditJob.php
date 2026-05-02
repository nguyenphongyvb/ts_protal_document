<?php

namespace App\Jobs\PriceCusTom;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Services\PriceCustom\FillDataToCusTomePriceTable;



class FillDataToPriceCusTomEditJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public int $timeout = 300;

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
    protected $fillData;
    protected $productDatas;
    public function __construct($productDatas)
    {
        $this->fillData = new FillDataToCusTomePriceTable();
        $this->productDatas = $productDatas;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        //gọi service

        foreach ($this->productDatas as $productData) {
            $this->fillData->fill1RowDataToTablePriceBookProduct($productData);
        }
        Log::channel('kiotviet_priceBookLocal')->info('handle Job');
    }
}

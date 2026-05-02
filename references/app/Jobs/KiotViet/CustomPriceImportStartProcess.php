<?php

namespace App\Jobs\KiotViet;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\OptionModel;
use App\Jobs\KiotViet\CustomPriceImportCountRowProcess;
use App\Jobs\KiotViet\CustomPriceImportMainProcess;
use App\Jobs\KiotViet\CustomPriceImportFailedProcess;


class CustomPriceImportStartProcess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $configName;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($configName)
    {
        $this->configName = $configName;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            $value = OptionModel::getValue($this->configName);
            if (!$value) {
                throw new \Exception("config value không tồn tại");
            }

            $fullFilePath = storage_path('app/' . $value->filePath);

            CustomPriceImportCountRowProcess::withChain([
                new CustomPriceImportMainProcess($this->configName, $fullFilePath),
            ])->dispatch($this->configName, $fullFilePath);
        } catch (\Exception $e) {
            Log::channel('sync_product_price_custom')->info($e->getMessage());
            CustomPriceImportFailedProcess::dispatch($this->configName);
        }
    }
}

<?php

namespace App\Jobs\KiotViet;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Api\KiotViet\KiotPriceBook;
use App\Services\KiotViet\KiotVietSyncProductPriceCustomService;
use App\Models\OptionModel;
use Illuminate\Support\Facades\Log;
use App\Jobs\KiotViet\CustomPriceImportCompletedProcess;
use Throwable;

class CustomPriceImportEachRowProcess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $configName;
    protected $customPriceProductData;
    protected $KiotVietSyncProductPriceCustomService = null;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($configName, $customPriceProductData)
    {
        $this->configName = $configName;
        $this->customPriceProductData = $customPriceProductData;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            if (!$this->KiotVietSyncProductPriceCustomService) {
                $kiotSyncPrice = new KiotPriceBook();
                $this->KiotVietSyncProductPriceCustomService = new KiotVietSyncProductPriceCustomService($kiotSyncPrice);
            }

            $existSavedCustomCost = false;
            $customBasePriceData = null;
            foreach ($this->customPriceProductData['customPrices'] as $customPriceData) {
                $isProfit = ((float) $customPriceData['price_value']) > 0;
                if ($isProfit) {
                    if ($customPriceData['id_kiotviet_book'] == "1000000") {
                        $customBasePriceData = $customPriceData;
                    } else {
                        $result = $this->KiotVietSyncProductPriceCustomService->pushProductPriceCustom(
                            $this->customPriceProductData['idKiotvietProduct'],
                            $customPriceData
                        );
                        if ($result) {
                            $this->KiotVietSyncProductPriceCustomService->saveProductPriceCustom(
                                $this->customPriceProductData['idKiotvietProduct'],
                                $customPriceData,
                                $existSavedCustomCost
                            );
                            $existSavedCustomCost = true;
                        } else {
                            throw new \Exception("Lỗi Đồng Bộ Trên KiotViet:" .  $this->customPriceProductData['sku'] . "-" . $customPriceData['id_kiotviet_book']);
                        }
                    }
                }
            }

            if ($customBasePriceData) {
                $result = $this->KiotVietSyncProductPriceCustomService->pushProductPriceCustom(
                    $this->customPriceProductData['idKiotvietProduct'],
                    $customBasePriceData
                );
                if ($result) {
                    $this->KiotVietSyncProductPriceCustomService->saveProductPriceCustom(
                        $this->customPriceProductData['idKiotvietProduct'],
                        $customBasePriceData,
                        $existSavedCustomCost
                    );
                    $existSavedCustomCost = true;
                    Log::channel('sync_product_price_custom_success')->info("Đồng Bộ Thành Công Trên KiotViet:" .  $this->customPriceProductData['sku'] . "-" . $customPriceData['id_kiotviet_book']);
                } else {
                    throw new \Exception("Lỗi Đồng Bộ Trên KiotViet:" .  $this->customPriceProductData['sku'] . "-" . $customPriceData['id_kiotviet_book']);
                }
            }

            $value = OptionModel::incrementAttrsValueWithLock($this->configName, ['doneProcesses']);
            if ($value->doneProcesses == $value->totalProcesses) {
                CustomPriceImportCompletedProcess::dispatch($this->configName);
            }
        } catch (\Exception $e) {
            Log::channel('sync_product_price_custom')->error($e->getMessage());
            $value = OptionModel::incrementAttrsValueWithLock($this->configName, ['failedProcesses', 'doneProcesses']);
            if ($value->doneProcesses == $value->totalProcesses) {
                CustomPriceImportCompletedProcess::dispatch($this->configName);
            }
        }
    }

    public function failed(Throwable $exception)
    {
        $value = OptionModel::incrementAttrsValueWithLock($this->configName, ['failedProcesses', 'doneProcesses']);
        if ($value->doneProcesses == $value->totalProcesses) {
            CustomPriceImportCompletedProcess::dispatch($this->configName);
        }
        Log::channel('sync_product_price_custom')->error("Job thất bại (" . $this->customPriceProductData['sku'] . "):" . $exception->getMessage());
    }
}

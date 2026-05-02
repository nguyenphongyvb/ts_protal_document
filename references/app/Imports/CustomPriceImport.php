<?php

namespace App\Imports;

use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;

use App\Models\OptionModel;
use App\Models\ProductModel;
use App\Jobs\KiotViet\CustomPriceImportEachRowProcess;

class CustomPriceImport implements OnEachRow, WithChunkReading, ShouldQueue
{
    protected string $configName;
    protected int $rowsPerChunk;
    protected int $costColumn;
    protected int $updatePriceColumn;
    protected int $skuColumn;
    protected int $startBookColumn;
    protected array $columns = [];

    public function __construct(string $configName, int $rowsPerChunk = 1000)
    {
        $this->configName = $configName;
        $this->rowsPerChunk = $rowsPerChunk;
        $this->skuColumn = 0;
        $this->costColumn = 3;
        $this->updatePriceColumn = 4;
        $this->startBookColumn = 5;
        $this->columns = range('A', 'Z');
    }

    public function chunkSize(): int
    {
        return $this->rowsPerChunk;
    }
    public function onRow(Row $row)
    {
        try {
            $rowArray = array_pad($row->toArray(), count($this->columns), "");
            $rowAssoc = array_combine($this->columns, $rowArray);

            $skuKey = $this->columns[$this->skuColumn];
            $sku = str_replace("\u{200B}", '', $rowAssoc[$skuKey]);
            $product = ProductModel::where("code_kiotviet", $sku)
                ->where('update_kiotviet', '!=', 'outofdate')
                ->where('status', 1)
                ->first();
            if ($product) {
                $value = OptionModel::getValue($this->configName);
                $customPriceProductData = $this->buildRowData($product, $rowAssoc, $value->bookIds);
                CustomPriceImportEachRowProcess::dispatch($this->configName, $customPriceProductData);
                OptionModel::incrementAttrsValueWithLock($this->configName, ['onRowProcesses']);
            } else {
                throw new \Exception("Lỗi Đông bộ: Không tồn tại " .  $sku);
            }
        } catch (\Exception $e) {
            Log::channel('sync_product_price_custom')->error($e->getMessage());
            OptionModel::incrementAttrsValueWithLock($this->configName, ['failedProcesses', 'doneProcesses', 'onRowProcesses']);
        }
    }
    private function buildRowData($product, $rowAssoc, $bookIds)
    {
        $data = [];
        $data['idKiotvietProduct'] = $product->id_kiotviet;
        $data['sku'] = $product->code_kiotviet;
        $data['customPrices'] = [];

        $cost = floatval($rowAssoc[$this->columns[$this->costColumn]]) ?? 0;
        $updatePrice = floatval($rowAssoc[$this->columns[$this->updatePriceColumn]]) ?? 0;
        $customBasePrice = ($updatePrice > 0) ? $updatePrice : $cost;

        $numberBooks = count($bookIds);
        $customPrice = [];
        for ($i = 0; $i < $numberBooks; $i++) {
            $priceValueColumn = $this->startBookColumn + $i * 3;
            $priceTypeColumn = $this->startBookColumn + $i * 3 + 1;

            $customPrice['id_kiotviet_book'] = $bookIds[$i];
            $customPrice['price_type'] = ($rowAssoc[$this->columns[$priceTypeColumn]]) ? 1 : 0;
            $customPrice['price_value'] = floatval($rowAssoc[$this->columns[$priceValueColumn]]) ?? 0;
            $customPrice['kiot_update_price'] = $updatePrice;

            if ($customPrice['price_type'] > 0) {
                $profit = ($customBasePrice * $customPrice['price_value']) / 100;
            } else {
                $profit = $customPrice['price_value'];
            }
            $customPrice['price_unit'] = $customBasePrice +  $profit;
            $customPrice['price_unit'] = ceil($customPrice['price_unit'] / 100) * 100;

            $data['customPrices'][] = $customPrice;
        }

        return $data;
    }

    public function getConfigName()
    {
        return $this->configName;
    }
}

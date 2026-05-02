<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Row;
use App\Models\OptionModel;
use Illuminate\Support\Facades\Log;
use App\Jobs\KiotViet\CustomPriceImportFailedProcess;


class CustomPriceImportCountRows implements OnEachRow, WithChunkReading
{
    protected $configName;
    protected $rowsPerChunk;
    public int $counter = 0;
    public $bookIds = [];

    protected int $startBookColumn;
    protected array $columns = [];


    public function __construct($configName, $rowsPerChunk = 1000)
    {
        $this->configName = $configName;
        $this->rowsPerChunk = $rowsPerChunk;
        $this->startBookColumn = 5;
        $this->columns = range('A', 'Z');
    }
    public function onRow(Row $row)
    {
        try {
            if ($row->getIndex() == 2) {
                $rowArray = array_pad($row->toArray(), count($this->columns), "");
                $rowAssoc = array_combine($this->columns, $rowArray);
                $this->bookIds = $this->calBookIds($rowAssoc);
            }
            $this->counter++;
        } catch (\Exception $e) {
            Log::channel('sync_product_price_custom')->info($e->getMessage());
            CustomPriceImportFailedProcess::dispatch($this->configName);
        }
    }
    public function chunkSize(): int
    {
        return $this->rowsPerChunk;
    }

    public function getTotalRows(): int
    {
        return $this->counter;
    }
    public function getBookIds(): array
    {
        return $this->bookIds;
    }

    private function calBookIds($rowAssoc)
    {
        $bookIds = [];
        $index = 0;
        foreach ($rowAssoc as $value) {
            if ($index < $this->startBookColumn) {
                $index++;
                continue;
            }

            if ($value) {
                $bookIds[] = $value;
            }
            $index++;
        }

        return $bookIds;
    }
}

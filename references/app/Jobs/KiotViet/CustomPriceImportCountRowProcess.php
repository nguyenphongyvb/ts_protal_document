<?php

namespace App\Jobs\KiotViet;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\OptionModel;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\CustomPriceImportCountRows;
use Illuminate\Support\Facades\Log;


class CustomPriceImportCountRowProcess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $fullFilePath;
    protected $configName;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($configName, $fullFilePath)
    {
        $this->configName = $configName;
        $this->fullFilePath = $fullFilePath;
    }
    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $value = OptionModel::getValue($this->configName);
        if (!$value) {
            throw new \Exception("config value không tồn tại");
        }
        $import = new CustomPriceImportCountRows($this->configName, 100);
        Excel::import($import,  $this->fullFilePath);
        $value->status = 'processing';
        $value->bookIds = $import->getBookIds();
        $value->totalProcesses = $import->getTotalRows();
        OptionModel::setValue($this->configName, $value);
    }
}

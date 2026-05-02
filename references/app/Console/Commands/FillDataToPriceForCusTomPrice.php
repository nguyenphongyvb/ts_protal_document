<?php

namespace App\Console\Commands;
use App\Services\PriceCustom\FillDataToCusTomePriceTable;
use Illuminate\Console\Command;

class FillDataToPriceForCusTomPrice extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'FillDataToPriceForCusTomPrice';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';
    protected $fillData;
    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->fillData = new FillDataToCusTomePriceTable();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->fillData->addJobToFillAllDataToTablePriceBookProduct();
        return 0;
    }
}

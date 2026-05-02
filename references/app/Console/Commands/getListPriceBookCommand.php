<?php

namespace App\Console\Commands;

use App\Services\KiotViet\KiotVietgetPriceBookService;
use Illuminate\Console\Command;

class getListPriceBookCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fillToTablePriceBookList';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $producPriceListService = new KiotVietgetPriceBookService();
        $producPriceListService->fillDataToPriceBookTable();
    }
}

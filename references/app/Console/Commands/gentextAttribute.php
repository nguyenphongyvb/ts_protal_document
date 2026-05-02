<?php

namespace App\Console\Commands;

use App\Models\ProductAttributeModel;
use App\Models\ProductModel;
use Illuminate\Console\Command;

class gentextAttribute extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gentextAttribute';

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
        $text = 14013642;
        // $text = 29334399;
        $productAttributes = ProductAttributeModel::select('name', 'value')
            ->where('id_kiotviet_product', $text)
            ->get();
        $lineAttribute = "";
        foreach ($productAttributes as $productAttribute) {
            $stringAttribute = $productAttribute->name . ": " . $productAttribute->value;
            $productChilds = ProductModel::where('id_master_product', $text)->where('update_kiotviet', '!=', 'outofdate')->whereNull('id_master_unit')->pluck('id_kiotviet');
            foreach ($productChilds as $productChild) {
                $productAttributes = ProductAttributeModel::select('name', 'value')
                    ->where('id_kiotviet_product', $productChild)
                    ->get();
                if ($productAttributes->isNotEmpty()) {
                    foreach ($productAttributes as $attribute) {
                        $stringAttribute .= ", " . $attribute->value;
                    }
                }
            }
            $lineAttribute .= $stringAttribute;
        }
        dd($lineAttribute);
    }
}

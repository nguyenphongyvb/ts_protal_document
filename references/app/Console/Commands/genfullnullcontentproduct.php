<?php

namespace App\Console\Commands;

use App\Models\ProductModel;
use App\Services\ProductContent\generateContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class genfullnullcontentproduct extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'genfullnullcontentproduct';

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
        $productIdNullContents = ProductModel::whereNull('content')->where('update_kiotviet', '!=', 'outofdate')->pluck('id');
        foreach ($productIdNullContents as $productIdNullContent) {
            try {
                $contentservice = new generateContent();
                $content = $contentservice->generate($productIdNullContent);
                $product = ProductModel::where('id', $productIdNullContent)->first();
                Log::info('đã chèn cho product mang id: ' . $productIdNullContent);
                $product->content = $content;
                $product->save();
            } catch (\Throwable $th) {
                Log::info('lỗi khi chèn cho product mang id: ' . $productIdNullContent);
            }
        }
        Log::info('chèn hoàn tất cho tất cả id bị null content');
    }
}

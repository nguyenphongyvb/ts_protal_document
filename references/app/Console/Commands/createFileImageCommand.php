<?php

namespace App\Console\Commands;

use App\Jobs\Command\addQueueCopyImageJob;
use App\Models\ProductImageModel;
use App\Models\ProductModel;
use App\Services\Command\copyImageToSkuFolderService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class createFileImageCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'imageSku:task {task}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'command control';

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
        $task = $this->argument('task');
        switch ($task) {
            case 'createFolder':
                $this->addfolder();
                break;
            case 'copyImageExists':
                $this->copyImageExist();
                break;
            default:
                $this->error("undefind '$task'");
        }
    }
    function addfolder()
    {
        $numofSkuMiss = 0;
        $skus = ProductModel::where('update_kiotviet', '!=', 'outofdate')->pluck('code_kiotviet');
        foreach ($skus as $sku) {
            $link = 'sanpham/' . $sku;
            if (!Storage::disk('public')->exists($link)) {
                Storage::disk('public')->makeDirectory($link);
                Log::info($sku);
                $numofSkuMiss++;
            }
        }
        dd("create done '$numofSkuMiss' folder");
    }
    function copyImageExist()
    {
        $this->pluckSkuToConfirmFolder();
        // $copyImageService = new copyImageToSkuFolderService();
        // $copyImageService->copy1folder();
    }
    function pluckSkuToConfirmFolder()
    { 
        // $sku = 'SP242001';
        // $product = ProductModel::select('id_kiotviet')->where('update_kiotviet','!=','outofdate')->where('code_kiotviet',$sku)->first();
        // $productImages = ProductImageModel::select('image')->where('id_kiotviet_product',$product->id_kiotviet)->get();
        // $linkImg = basename($productImages[0]->image);
        // dd($linkImg);

        ProductModel::where('update_kiotviet', '!=', 'outofdate')
            ->pluck('code_kiotviet')
            ->chunk(50)
            ->each(function ($skus) {
                addQueueCopyImageJob::dispatch($skus);
            });
    }
}

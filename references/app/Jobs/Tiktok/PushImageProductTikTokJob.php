<?php

namespace App\Jobs\Tiktok;

use App\Api\Tiktok\TiktokUploadProductImage;
use App\Models\Tiktok\tiktokProductImageModel;
use App\Services\Tiktok\PushImageToTiktokService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PushImageProductTikTokJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $timeout = 1200; //set thời gian là 20 phút

    public $tries = 2;
    public $images;

    // Constructor nhận $products
    public function __construct($images)
    {
        $this->images = $images; // Lưu vào thuộc tính của class
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        //thực hiện up ảnh và thông tin
        $productImages = $this->images;
        $this->buildDataPushImage($productImages);
    }
    public function buildDataPushImage($productImages)
    {
        foreach ($productImages as $productImage) {
            foreach ($productImage['images'] as $image) {
                $chunk = [
                    'id' => $productImage['id'],
                    'images' => $image
                ];
                $response = $this->uploadImage($chunk);
                $this->createInfoToModel($response, $chunk['id']);
                $response = json_decode($response, true);
                if (isset($response['error'])) {
                    Log::channel("tiktok")->info($productImage['id']);
                    Log::channel("tiktok")->info($response['error']);
                } else {
                    Log::channel("tiktok")->info($productImage['id']);
                    Log::channel("tiktok")->info('Success');
                }
            }
        }
    }
    public function uploadImage($chunk)
    {
        $postProductImage = new TiktokUploadProductImage();
        $imageFilePath = $chunk['images'];
        return $postProductImage->uploadImage($imageFilePath);
    }
    public function createInfoToModel($responseJson, $id_kiotviet)
    {
        $responseJson = json_decode($responseJson, true);
        if (isset($responseJson['code']) && $responseJson['code'] !== 0) {
            Log::channel("tiktok")->info("Error: {$responseJson['message']}");
            return;
        }
        tiktokProductImageModel::create([
            'id_kiotviet' => $id_kiotviet,
            'uri' => $responseJson['data']['uri'],
            'url' => $responseJson['data']['url'],
            'width' => $responseJson['data']['width'],
            'height' => $responseJson['data']['height'],
            'use_case' => $responseJson['data']['use_case'],
        ]);
        Log::channel("tiktok")->info("Created link for product {$id_kiotviet}: {$responseJson['data']['url']}");
    }
}

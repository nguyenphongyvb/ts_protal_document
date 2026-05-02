<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Jobs\KiotViet\StockUpdateKiot;
use App\Services\Webhook\EventWebHookSContainerService;

class KiotWebHookController extends Controller
{
    protected $service;
    public function __construct(EventWebHookSContainerService $service)
    {
        $this->service = $service;
    }
    public function stockUpdate(Request $request)
    {
        Log::channel("stockUpdate")->info("stock update");
        $svc = $this->service->stockUpdateService();
        $nameLogChannel = "stockUpdate";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    //products
    public function productUpdate(Request $request)
    {
        $svc = $this->service->productUpdateService();
        // $svc = false;
        $nameLogChannel = "productUpdate";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    public function productDelete(Request $request)
    {
        $svc = $this->service->productDeleteService();
        // $svc = false;
        $nameLogChannel = "productDelete";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    //pricebooks
    public function priceBookUpdate(Request $request)
    {
        $svc = $this->service->priceBookUpdateService();
        // $svc = false;
        $nameLogChannel = "pricebookUpdate";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    public function priceBookDelete(Request $request)
    {
        // $svc = $this->service->priceBookDeleteService();
        $svc = false;
        $nameLogChannel = "pricebookDelete";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    //branchs
    public function branchUpdate(Request $request)
    {
        $svc = $this->service->branchUpdateService();
        // $svc = false;
        $nameLogChannel = "branchUpdate";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    public function branchDelete(Request $request)
    {
        $svc = $this->service->branchDeleteService();
        // $svc = false;
        $nameLogChannel = "branchDelete";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    //categorys
    public function categoryUpdate(Request $request)
    {
        // $svc = $this->service->productUpdateService();
        $svc = false;
        $nameLogChannel = "categoryUpdate";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    public function categoryDelete(Request $request)
    {
        // $svc = $this->service->productUpdateService();
        $svc = false;
        $nameLogChannel = "categoryDelete";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    //pricebookdetails
    public function pricebookdetailUpdate(Request $request)
    {
        $svc = $this->service->priceBookDetailUpdateService();
        // $svc = false;
        $nameLogChannel = "pricebookdetailUpdate";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    public function pricebookdetailDelete(Request $request)
    {
        // $svc = $this->service->priceBookDetailDeleteService();
        $svc = false;
        $nameLogChannel = "pricebookdetailDelete";
        $this->controllerWebHookFlow($svc, $request, $nameLogChannel);
    }
    // short flow
    private function runServiceFlow($service, $payload)
    {
        //basic flow form receive json valid and handle
        return $service->setPayLoad($payload->getContent())->validate()->handle();
    }
    private function controllerWebHookFlow($svc, $pageLoad, $nameLog)
    {
        if ($svc) {
            $this->runServiceFlow($svc, $pageLoad);
        }
        $this->logCnl($pageLoad, $nameLog);
        return json_encode("done");
    }
    private function logCnl(Request $request, $channelName)
    {
        Log::channel($channelName)->info($channelName . ": KiotSend");
        Log::channel($channelName)->info(print_r(json_decode($request->getContent(), 1), 1));
    }
}

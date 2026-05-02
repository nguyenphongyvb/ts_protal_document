<?php

namespace App\Services\Webhook;

use App\Services\Webhook\EventDelete\KiotVietBranchDeleteService;
use App\Services\Webhook\EventDelete\KiotVietCategoryDeleteService;
use App\Services\Webhook\EventDelete\KiotVietPriceBookDeleteService;
use App\Services\Webhook\EventDelete\KiotVietPriceBookDetailDeleteService;
use App\Services\Webhook\EventDelete\KiotVietProductDeleteService;
use App\Services\Webhook\EventUpdate\KiotVietBranchUpdateService;
use App\Services\Webhook\EventUpdate\KiotVietCategoryUpdateService;
use App\Services\Webhook\EventUpdate\KiotVietPriceBookDetailUpdateService;
use App\Services\Webhook\EventUpdate\KiotVietPriceBookUpdateService;
use App\Services\Webhook\EventUpdate\KiotVietProductUpdateService;
use App\Services\Webhook\EventUpdate\KiotVietStockUpdateService;


class EventWebHookSContainerService
{
    protected $branchUpdateService;
    protected $categoryUpdateService;
    protected $priceBookDetailUpdateService;
    protected $priceBookUpdateService;
    protected $productUpdateService;
    protected $branchDeleteService;
    protected $categoryDeleteService;
    protected $priceBookDeleteService;
    protected $priceBookDetailDeleteService;
    protected $productDeleteService;
    protected $stockUpdateService;

    public function branchUpdateService()
    {
        $this->branchUpdateService = new KiotVietBranchUpdateService();
        return $this->branchUpdateService;
    }
    public function branchDeleteService()
    {
        $this->branchDeleteService = new KiotVietBranchDeleteService();
        return $this->branchDeleteService;
    }
    public function categoryUpdateService()
    {
        $this->categoryUpdateService = new KiotVietCategoryUpdateService();
        return $this->categoryUpdateService;
    }
    public function categoryDeleteService()
    {
        $this->categoryDeleteService = new KiotVietCategoryDeleteService();
        return $this->categoryDeleteService;
    }
    public function priceBookDetailUpdateService()
    {
        $this->priceBookDetailUpdateService = new KiotVietPriceBookDetailUpdateService();
        return $this->priceBookDetailUpdateService;
    }
    public function priceBookDetailDeleteService()
    {
        $this->priceBookDetailDeleteService = new KiotVietPriceBookDetailDeleteService();
        return $this->priceBookDetailDeleteService;
    }
    public function priceBookUpdateService()
    {
        $this->priceBookUpdateService = new KiotVietPriceBookUpdateService();
        return $this->priceBookUpdateService;
    }
    public function priceBookDeleteService()
    {
        $this->priceBookDeleteService = new KiotVietPriceBookDeleteService();
        return $this->priceBookDeleteService;
    }
    public function productUpdateService()
    {
        $this->productUpdateService = new KiotVietProductUpdateService();
        return $this->productUpdateService;
    }
    public function productDeleteService()
    {
        $this->productDeleteService = new KiotVietProductDeleteService();
        return $this->productDeleteService;
    }
    public function stockUpdateService()
    {
        $this->stockUpdateService = new KiotVietStockUpdateService();
        return $this->stockUpdateService;
    }
    
}

<?php

namespace App\Services\Product;

use App\Contracts\Repositories\ProductLv2RepoContract;
use App\Repositories\ProductLv2Repo;

use App\Contracts\Product\ProductDetailServiceContract;
use App\Services\Product\ProductDetailService;

use App\Repositories\Traits\RatingStarList;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Log;


use App\Contracts\Product\ProductLv2ServiceContract;

class ProductLv2Service implements ProductLv2ServiceContract
{
    use RatingStarList;

    private ProductLv2RepoContract $productLv2Repo;
    private ProductDetailServiceContract $productDetailService;

    public function __construct(){
        $this->productLv2Repo = new ProductLv2Repo();
        $this->productDetailService = new ProductDetailService();
    }

    public function getRandomMasterProducts($id, int $numberProductItems = 2, $isWholesaler=false){
        $activeMasterProducts = $this->productLv2Repo->getRandomMasterProducts($id, $numberProductItems);

        foreach($activeMasterProducts as &$product){
            $product->starItemList = $this->getRatingStarList($product->averagePoint);
            $this->productDetailService->setMinMaxPrice($product, $isWholesaler);
        }
        return $activeMasterProducts;
    }

}



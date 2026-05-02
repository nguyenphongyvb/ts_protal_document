<?php

namespace App\Services\Product;

use App\Contracts\Repositories\ProductLv1RepoContract;
use App\Repositories\ProductLv1Repo;

use App\Contracts\Product\ProductDetailServiceContract;
use App\Services\Product\ProductDetailService;

use App\Repositories\Traits\RatingStarList;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Log;

use App\Contracts\Product\ProductLv1ServiceContract;

class ProductLv1Service implements ProductLv1ServiceContract
{
    use RatingStarList;

    private ProductLv1RepoContract $productLv1Repo;
    private ProductDetailServiceContract $productDetailService;

    public function __construct(){
        $this->productLv1Repo = new ProductLv1Repo();
        $this->productDetailService = new ProductDetailService();
    }

    public function getRandomMasterProductsOfProductLv1s(int $numberProductItems = 6, $isWholesaler=false){
        $categoriesProducts = $this->productLv1Repo->getRandomMasterProductsOfProductLv1s($numberProductItems);
        foreach($categoriesProducts as &$category){
            foreach($category->activedMasterProducts as &$product){
                $product->totalProduct = (!empty($product->activeInvetories) && isset($product->activeInvetories[0])) ? $product->activeInvetories[0]->on_hand : 0;
                foreach($product->dependentAttributeProducts as $attributeProduct){
                    $product->totalProduct += $attributeProduct->activeInvetories[0]->on_hand;
                }
                $product->starItemList = $this->getRatingStarList($product->averagePoint);
                $this->productDetailService->setMinMaxPrice($product, $isWholesaler);
            }
        }
        return $categoriesProducts;
    }

}



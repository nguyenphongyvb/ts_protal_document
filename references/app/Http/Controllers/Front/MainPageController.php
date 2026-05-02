<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Contracts\Repositories\ProductLv1RepoContract;
use App\Repositories\ProductLv1Repo;

class MainPageController extends Controller
{
    private ProductLv1RepoContract $productLv1Repo;

    public function __construct(){
        $this->productLv1Repo = new ProductLv1Repo();

    }

    public function getProductMenu(){
        $productsMenu =  $this->productLv1Repo->getHierarchyProducts(3);
        return view('front.components.navigation.product_menu',[
            'productsMenu' => $productsMenu
        ]);
    }
}

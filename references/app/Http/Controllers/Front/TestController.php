<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


use App\Services\GoogleShopping\GoogleShoppingService;
use App\Services\KiotViet\KiotVietImageService;
use App\Contracts\Repositories\ProductLv1RepoContract;
use App\Contracts\Repositories\ProductRepoContract;
use App\Contracts\Product\ProductDetailServiceContract;
use App\Contracts\Sendo\SendoSyncCategoryServiceContract;
use App\Contracts\Sendo\SendoSyncProductServiceContract;
use Image;
use Illuminate\Support\Facades\Storage;
use App\Services\GoogleShopping\MerchantApiProductService;
use App\Services\GoogleShopping\MerchantApiService;


use App\Models\ProductModel;

use App\Api\Sendo\SendoCategory;

class TestController extends Controller
{
    private ProductLv1RepoContract $productLv1Repo;
    private ProductRepoContract $productRepo;
    private ProductDetailServiceContract $productDetailService;
    private SendoSyncCategoryServiceContract $sendoSyncCategoryService;
    private SendoSyncProductServiceContract $sendoSyncProductService;


    private SendoCategory $sendoCategory;

    public function __construct(
        ProductLv1RepoContract $productLv1Repo,
        ProductRepoContract $productRepo,
        ProductDetailServiceContract $productDetailService,
        SendoSyncCategoryServiceContract $sendoSyncCategoryService,
        SendoSyncProductServiceContract $sendoSyncProductService

    ) {
        $this->productLv1Repo = $productLv1Repo;
        $this->productRepo =  $productRepo;
        $this->productDetailService =  $productDetailService;
        $this->sendoSyncCategoryService =  $sendoSyncCategoryService;
        $this->sendoSyncProductService =  $sendoSyncProductService;


        $this->sendoCategory =  new SendoCategory();
    }

    public function getProductBySKU()
    {
        $result = $this->sendoSyncProductService->getSendoProductId("SP2300931");
        dd($result);
    }

    public function jpgCreate()
    {
        $this->sendoSyncProductService->jpgCreate();
    }
    public function testSendoCategory()
    {
        $results = $this->sendoSyncCategoryService->syncCategoryInformation();
        dd($results);
    }

    public function testSendoProduct()
    {
        $results = $this->sendoSyncProductService->pushProductToSendo();
        dd($results);
    }

    public function testGoogleShopping()
    {
        $googleShoppingService = new GoogleShoppingService();
        $results = $googleShoppingService->getAllActivedProduct();
        dd($results);
    }

    public function testFixedUploadImage()
    {
        $fixedImage = new KiotVietImageService();
        $results = $fixedImage->fixedUpdateImages();
        dd($results);
    }

    public function mergeGroupProduct()
    {
        $isWholesaler = false;
        if (Auth::check() && Auth::user()->unlock(103)) {
            $isWholesaler = true;
        }

        $slug = "keo-inox-2-mau";

        $product = $this->productDetailService->getBunchOfProduct($slug, $isWholesaler);

        if (!$product) {
            return redirect()->route('front.home');
        }

        $bunchOfProDuctsData = $this->productDetailService->getBunchOfProductData($product);



        dd($bunchOfProDuctsData);

        return "hihi";
    }

    public function testGoogleMerchant()
    {
        $merchantApiProductService = new MerchantApiProductService();
        $results = $merchantApiProductService->getAllActivedProduct();
        dd($results);
    }
    public function testRegisterGCP()
    {
        $merchantApiProductService = new MerchantApiService();
        $results = $merchantApiProductService->registerGcp();
        dd($results);
    }
    public function testCreateDataSource()
    {
        $merchantApiProductService = new MerchantApiService();
        $results = $merchantApiProductService->createDataSources();
        dd($results);
    }
}

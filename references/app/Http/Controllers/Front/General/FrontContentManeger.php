<?php

namespace App\Http\Controllers\Front\General;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;

use App\Models\ContactModel;

use App\Contracts\Repositories\ProductLv1RepoContract;
use App\Repositories\ProductLv1Repo;

use App\Models\PostLv1Model;

use App\Models\IntroductionModel;
use App\Models\PolicyModel;
use App\Models\SupportModel;
use App\Services\SubmitForm\SubmitFormManagementService;

class FrontContentManeger extends Controller
{
    protected array $static;
    const DEFAULT_AUTHOR = "Tuyết Sơn";
    const IMAGE_DIR = "/upload/images";
    private ProductLv1RepoContract $productLv1Repo;
    protected ContactModel $contact;
    private SubmitFormManagementService $SubmitFormService;
    protected function __construct()
    {
        $this->SubmitFormService = new SubmitFormManagementService();


        $this->static['js'][] = '/assets/common/js/splide/js/splide.min.js';
        // $this->static['js'][] = 'https://cdn.jsdelivr.net/npm/@splidejs/splide@3.6.12/dist/js/splide.min.js';
        $this->static['js_footer'][] = 'https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js';
        $this->static['js_footer'][] = '/assets/common/js/general.js';

        // Cache keys for master data
        $productsMenuCacheKey = 'products_menu';
        $contactCacheKey = 'contact';
        $articleMenuCacheKey = 'article_menu';
        $introductionsCacheKey = 'introductions';
        $policiesCacheKey = 'policies';
        $supportsCacheKey = 'supports';

        $productsMenu = Cache::remember($productsMenuCacheKey, now()->addHours(24), function () {
            $this->productLv1Repo = new ProductLv1Repo();
            return $this->productLv1Repo->getHierarchyProducts(1);
        });
        $this->contact = Cache::remember($contactCacheKey, now()->addHours(24), function () {
            return ContactModel::first();
        });
        $articleMenu = Cache::remember($articleMenuCacheKey, now()->addHours(24), function () {
            return PostLv1Model::select('id', 'title', 'slug')->where('status', 1)->get();
        });
        $introductions = Cache::remember($introductionsCacheKey, now()->addHours(24), function () {
            return IntroductionModel::select('id', 'title', 'slug')->where('status', 1)->get();
        });
        $policies = Cache::remember($policiesCacheKey, now()->addHours(24), function () {
            return PolicyModel::select('id', 'title', 'slug')->where('status', 1)->get();
        });
        $supports = Cache::remember($supportsCacheKey, now()->addHours(24), function () {
            return SupportModel::select('id', 'title', 'slug')->where('status', 1)->get();
        });

        $ip = request()->ip();
        $activedCaptcha = $this->SubmitFormService->isActiveCaptcha($ip);
        $searchField = 'san-pham';

        $shareData = [
            'contact' => $this->contact,
            'productsMenu' => $productsMenu,
            'articleMenu' => $articleMenu,
            'introductions' => $introductions,
            'policies' => $policies,
            'supports' => $supports,
            'searchField' => $searchField,
            'activedCaptcha' => $activedCaptcha,
        ];
        view::share($shareData);
    }

    protected function setMetaPage($metaData, $folder = "meta_page", $type = "thumb")
    {
        $metaHead = new \stdClass;
        $metaHead->meta_title = $metaData->meta_title;
        $metaHead->meta_keywords = $metaData->meta_keywords;
        $metaHead->meta_description = $metaData->meta_description;
        $metaHead->canonical = (request()->path() != "/") ? env('CANONICAL_URL') . "/" . request()->path() : env('CANONICAL_URL');

        if ($type) {
            $type = $type . "/";
        }
        $metaHead->image = request()->getSchemeAndHttpHost() . self::IMAGE_DIR . "/" . $folder . "/" . $type . $metaData->image;
        $metaHead->author = self::DEFAULT_AUTHOR;

        return $metaHead;
    }

    protected function setMetaProduct($metaData, $folder, $type = "thumb")
    {
        $metaHead = new \stdClass;
        $metaHead->meta_title = $metaData->meta_title;
        $metaHead->meta_keywords = $metaData->meta_keywords;
        $metaHead->meta_description = $metaData->meta_description;
        $metaHead->canonical = (request()->path() != "/") ? env('CANONICAL_URL') . "/" . request()->path() : env('CANONICAL_URL');

        if ($type) {
            $type = $type . "/";
        }
        if ($metaData->image_kiotviet) {
            $metaHead->image = $metaData->image_kiotviet;
        } elseif ($metaData->image) {
            $metaHead->image = request()->getSchemeAndHttpHost() . self::IMAGE_DIR . "/" . $folder . "/" . $type . $metaData->image;
        }

        if (isset($metaData->author)) {
            $metaHead->author = $metaData->author;
        } else {
            $metaHead->author = self::DEFAULT_AUTHOR;
        }

        return $metaHead;
    }
    protected function setMetaArticle($metaData, $folder, $type = "thumb")
    {
        $metaHead = new \stdClass;
        $metaHead->meta_title = $metaData->meta_title;
        $metaHead->meta_keywords = $metaData->meta_keywords;
        $metaHead->meta_description = $metaData->meta_description;
        $metaHead->canonical = (request()->path() != "/") ? env('CANONICAL_URL') . "/" . request()->path() : env('CANONICAL_URL');

        if ($type) {
            $type = $type . "/";
        }
        if ($metaData->image_kiotviet) {
            $metaHead->image = $metaData->image_kiotviet;
        } elseif ($metaData->image) {
            $metaHead->image = request()->getSchemeAndHttpHost() . self::IMAGE_DIR . "/" . $folder . "/" . $type . $metaData->image;
        }

        if (isset($metaData->author)) {
            $metaHead->author = $metaData->author;
        } else {
            $metaHead->author = self::DEFAULT_AUTHOR;
        }

        return $metaHead;
    }
}

<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

use Maatwebsite\Excel\Facades\Excel;
use App\Exports\Sheets\CommonQuote;
use App\Exports\Sheets\CategoryQuote;

use App\Models\MetaPageModel;
use App\Models\ContactModel;
use App\Models\BannerModel;

use App\Models\ProductModel;


use App\Models\ProductLv1Model;
use App\Models\ProductLv2Model;
use App\Models\ProductLv3Model;

use App\Plugins\Paging;

use App\Http\Controllers\Front\General\FrontContentManeger;

class FeatureQuoteDownload extends FrontContentManeger
{
    function __construct() {}

    public function exportQuote(Request $request, $type)
    {
        switch ($type) {
            case 'retailer':
                $nameSubfix = 'le';
                break;
            case 'wholesaler':
                $nameSubfix = 'sy';
                break;
            case 'salervip':
                $nameSubfix = 'sy-vip';
                break;
            case 'provideservice':
                $nameSubfix = 'dich-vu';
                break;
            case 'ecommerce':
                $nameSubfix = 'tmdt';
                break;
            case 'export':
                $nameSubfix = 'xuat-dung';
                break;
            default:
                $nameSubfix = 'le';
                return Excel::download(new CommonQuote($type), 'bang-gia-' . $nameSubfix . '.xlsx');
        }
    }
    public function exportCategoryQuote(Request $request, $type, $categoryId)
    {
        switch ($type) {
            case 'retailer':
                $nameSubfix = 'le';
                break;
            case 'wholesaler':
                $nameSubfix = 'sy';
                break;
            case 'salervip':
                $nameSubfix = 'sy-vip';
                break;
            case 'provideservice':
                $nameSubfix = 'dich-vu';
                break;
            case 'ecommerce':
                $nameSubfix = 'tmdt';
                break;
            case 'export':
                $nameSubfix = 'xuat-dung';
                break;
            default:
                $nameSubfix = 'le';
        }

        $category = ProductLv1Model::select("slug")->where('id', $categoryId)->first();
        $nameSubfix .= "-" . $category->slug;

        return Excel::download(new CategoryQuote($categoryId, $type), 'bang-gia-' . $nameSubfix . '.xlsx');
    }
}

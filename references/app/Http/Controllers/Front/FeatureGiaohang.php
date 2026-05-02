<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

use App\Models\MetaPageModel;
use App\Models\BannerModel;

use App\Models\ProductLv1Model;
use App\Models\ProductModel;
use App\Models\OrderOrderRepo;

use App\Api\GiaoHang\GiaoHangTietKiem;

use App\Http\Controllers\Front\General\FrontContentManeger;
class FeatureGiaohang extends FrontContentManeger
{
    function __construct(){

        parent::__construct();

    }
    function testGHTK(){
        $ghtk = new GiaoHangTietKiem();
        $ghtk->testAPI();
    }
}

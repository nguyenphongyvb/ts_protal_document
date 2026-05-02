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


// use Socialite;


use App\Models\MetaPageModel;


use App\Http\Controllers\Front\General\FrontContentManeger;
class FrontBulkOrderPage extends FrontContentManeger
{
    function __construct(){


        parent::__construct();
    }

    public function bulkOrder(Request $request){

        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData)
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        else
            $metaHead = null;

        return view('front.pages.bulk_order',[
            'metaHead' => $metaHead,
            'static' => $this->static,
        ]);
    }
}

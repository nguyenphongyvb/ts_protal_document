<?php

namespace App\Http\Controllers\Admin\EcommerceExchange;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

use Validator;
use App\Models\ProductLv3Model;
use App\Models\Sendo\SendoCategoryModel;
use App\Models\Sendo\SendoSyncWithLv3CategoryModel;

use App\Http\Controllers\Admin\General\AdminContentManeger;

class SendoProductLv3SyncController extends AdminContentManeger
{
    protected $dataTable;
    protected $labelSession;
    private $labelRoute;
    private $labelModel;
    private $imagesDir;
    private $validRequest;
    protected $search_field;
    protected $sortColumnArray;
    protected $groupcolumnArray;
    protected $view;
    protected $static;

    public function __construct(){
        $this->dataTable = "product_lv3s";

        //label table
        $this->labelSession = 'ProductLv3SyncSendo';
        //label route
        $this->labelRoute = 'product-lv3-sync-sendo';
        //label model
        $this->labelModel ='product_lv3';

        //search field
        $this->search_field = 'title';
        $this->sortColumnArray = ['no','title','status'];
        // groups id column
        $this->groupcolumnArray = array(
                                    'lv1'=>'id_kiotviet_lv1',
                                    'lv2'=>'id_kiotviet_lv2',
                                    'lv3'=>'id_kiotviet_lv3',
                                );

        // view name space
        $this->view = array();
        $this->view['dir'] = 'product_lv3_sync_sendo';

        //css and js
        $this->static = array();
        $this->static['css'] = array();
        $this->static['css'][] = '/assets/common/css/bootstrap5/bootstrap.min.css';
        $this->static['css'][] = '/assets/admin/css/layout.css';

        $this->static['js'] = array();
        $this->static['js'][] = '/assets/common/js/bootstrap5/bootstrap.min.js';
        $this->static['js'][] = 'https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js';
        $this->static['js'][] = '/assets/common/js/general.js';

        // menu bar
        $menu = array();
        $menu['name_lv1'] = 'product_sync';
        $menu['name_lv2'] = 'product_lv3_sync_sendo';

        //share
        view::share([
            'menu'=>$menu,
            'labelRoute'=>$this->labelRoute,
            'labelModel'=>$this->labelModel,
            'imagesDir'=>$this->imagesDir,
            'groupcolumnArray' => $this->groupcolumnArray,
        ]);

    }
    public function index(Request $request){
        $this->static['css'][] = '/assets/admin/css/list_items.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Đồng Bộ danh mục cấp 3 sendo';
        $groupLv1s = DB::table('product_lv1s')->select('title','id','id_kiotviet')->get();
        $groupLv2s = DB::table('product_lv2s')->select('title','id','id_kiotviet','id_kiotviet_lv1')->get();

        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);

        $sendoC2 = SendoCategoryModel::select("sendo_id", "name", "parent_id", "level")->where('level', 2)->get();
        $sendoC3 = SendoCategoryModel::select("sendo_id", "name", "parent_id", "level")->where('level', 3)->get();
        $sendoC4 = SendoCategoryModel::select("sendo_id", "name", "parent_id", "level")->where('level', 4)->get();
        $sendoSyncWithGroupLv3s = SendoSyncWithLv3CategoryModel::select("product_lv3_id", "sendo_lv2_id", "sendo_lv3_id", "sendo_lv4_id")
           ->get();

        return view('admin.pages.'. $this->view['dir'].'.index',[
            'pageInfo' => $pageInfo,
            'groupLv1s' => $groupLv1s,
            'groupLv2s' => $groupLv2s,

            'sendoC2Json' => json_encode($sendoC2),
            'sendoC3Json' => json_encode($sendoC3),
            'sendoC4Json' => json_encode($sendoC4),
            'sendoSyncWithGroupLv3s' => json_encode($sendoSyncWithGroupLv3s),

            'listConfig' => $listConfig,
            'listItems'=> $listItems,
            'paging' => $paging,
            'static' => $this->static,
        ]);
    }
    public function syncData(Request $request){
        $syncItem = SendoSyncWithLv3CategoryModel::where('product_lv3_id', $request->productLv3Id)->first();
        if(!$syncItem){
            $syncItem = new SendoSyncWithLv3CategoryModel();
            $syncItem->product_lv3_id = $request->productLv3Id;
        }
        $syncItem->sendo_lv2_id = $request->sendoLv2Id;
        $syncItem->sendo_lv3_id = $request->sendoLv3Id;
        $syncItem->sendo_lv4_id = $request->sendoLv4Id;
        $syncItem->save();
        return json_encode($syncItem);
    }
}

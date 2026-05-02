<?php

namespace App\Http\Controllers\Admin\Network;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Auth;
use Mail;


use Validator;
use App\Models\ProductModel;
use App\Models\User;

use App\Http\Controllers\Admin\General\AdminContentManeger;
class AdminProductRatingController extends AdminContentManeger
{

    function __construct(){
        //object item
        $this->dataTable = 'rating_products';
        //label table
        $this->labelSession = 'Rating_Product';
        //label route
        $this->labelRoute = 'productrating';
        //label model
        $this->labelModel ='RatingProduct';

        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/productRating';
        $this->imagesDir['standard'] = 'upload/images/productRating/standard';
        $this->imagesDir['thumb'] = 'upload/images/productRating/thumb';

        // $this->validRequest = array(
        //     'title' => 'required | max:512',
        //     'slug' => 'max:512',
        //     'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        //     'no' => 'numeric|digits_between:1,11',

        // );

        //search field
        $this->search_field = 'first_name';
        $this->sortColumnArray = ['state_code','last_name','created_at'];
        // groups id column
        $this->groupcolumnArray = array(
                                    'lv1'=>'order_transaction_states.code',
                                );


        // view name space
        $this->view = array();
        $this->view['dir'] = 'productrating';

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
        $menu['name_lv1'] = 'network';
        $menu['name_lv2'] = 'productrating';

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
        $pageInfo['header'] = 'Danh sách đơn hàng';
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        foreach($listItems as $key =>$item){
            $listItems[$key]->user = User::where('id',$item->user_id)->first();
            $listItems[$key]->product = ProductModel::where('id',$item->product_id)->first();

        }
        return view('admin.pages.'. $this->view['dir'].'.index',[
            'pageInfo' => $pageInfo,

            'listConfig' => $listConfig,
            'listItems'=> $listItems,
            'paging' => $paging,
            'static' => $this->static,
        ]);
    }

    protected function ajaxItemsDataArray($request){
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        foreach($listItems as $key =>$item){
            $listItems[$key]->user = User::where('id',$item->user_id)->first();
            $listItems[$key]->product = ProductModel::where('id',$item->product_id)->first();

        }
        //response HTML
        $responseData['html'] = view('admin.components.'. $this->view['dir'].'.list_data_board',[
            'listConfig'=>$listConfig,
            'listItems'=> $listItems,
            'paging' => $paging
        ])->render();

        return $responseData;
    }
}

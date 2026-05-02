<?php

namespace App\Http\Controllers\Admin\ProductKiot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

use App\Http\Controllers\Admin\General\AdminContentManeger;
use App\Models\PriceBookModel;
use App\Repositories\ProductLv1Repo;

class AdminProductQuoteController extends AdminContentManeger
{

    function __construct(){
        //object item
        $this->dataTable = 'products';
        //label table
        $this->labelSession = 'Product';
        //label route
        $this->labelRoute = 'product';
        //label model
        $this->labelModel ='product';
        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/product';
        $this->imagesDir['standard'] = 'upload/images/product/standard';
        $this->imagesDir['thumb'] = 'upload/images/product/thumb';

        $this->validRequest = array(
            'title' => 'required | max:512',
            'code_kiotviet'=>'required | max:50',
            'bar_code'=>'max:50',
            'no' => 'numeric|digits_between:1,11',
            'slug' => 'max:512',
            'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'description' => 'max:1000',
            'meta_description' => 'max:160',
            'meta_title'=>'max:60'
        );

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
        $this->view['dir'] = 'product';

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
        $menu['name_lv1'] = 'product';
        $menu['name_lv2'] = 'product_quote';
        $this->productLv1Repo = new ProductLv1Repo();
        //share
        view::share([
            'menu'=>$menu,
            'labelRoute'=>$this->labelRoute,
            'labelModel'=>$this->labelModel,
            'imagesDir'=>$this->imagesDir,
            'groupcolumnArray' => $this->groupcolumnArray,
        ]);

    }
    
    public function quoteDownload(Request $request){   
        $this->static['css'][] = '/assets/admin/css/list_items.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Danh sách Tải bản báo giá';
        $productsMenu =  $this->productLv1Repo->getHierarchyProducts(1);
        $listQuotes = PriceBookModel::where('status', 1)->get();
        return view('admin.pages.'. $this->view['dir'].'.quoteList',[
            'productsMenu' => $productsMenu,
            'listQuotes' => $listQuotes,
            'static' => $this->static,
        ]);
    }    
}

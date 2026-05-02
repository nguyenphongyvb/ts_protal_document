<?php

namespace App\Http\Controllers\Admin\Product;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Admin\General\AdminContentManeger;
use App\Models\PriceBookModel;

class AdminPriceBookOrderController extends AdminContentManeger
{

    function __construct()
    {
        $this->dataTable = 'price_books';
        $this->labelSession = 'Price_books';
        $this->labelRoute = 'pricebooks';
        $this->labelModel = 'price_books';

        $this->view = array();
        $this->view['dir'] = 'pricebookorder';

        $this->static = array();
        $this->static['css'] = array();
        $this->static['css'][] = '/assets/common/css/bootstrap5/bootstrap.min.css';
        $this->static['css'][] = '/assets/admin/css/layout.css';

        $this->static['js'] = array();
        $this->static['js'][] = '/assets/common/js/bootstrap5/bootstrap.min.js';
        $this->static['js'][] = 'https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js';
        $this->static['js'][] = '/assets/common/js/general.js';

        $this->search_field = "no";

        $menu = array();
        $menu['name_lv1'] = 'product';
        $menu['name_lv2'] = 'price_books';

        view::share([
            'menu' => $menu,
            'labelRoute' => $this->labelRoute,
            'labelModel' => $this->labelModel,
        ]);
    }
    public function index(Request $request)
    {
        $this->static['css'][] = '/assets/admin/css/list_items.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Chỉnh sửa thứ tự bảng giá';

        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        return view('admin.pages.' . $this->view['dir'] . '.index', [
            'pageInfo' => $pageInfo,
            'listConfig' => $listConfig,
            'listItems' => $listItems,
            'paging' => $paging,
            'static' => $this->static
        ]);
    }
    public function saveData(request $request)
    {
        $dataPriceNoOrder = $request->arrayNoOrder;
        foreach ($dataPriceNoOrder as $data) {
            $priceBook = PriceBookModel::where('id_kiotviet_book', $data['id_kiotviet_book'])->first();
            $priceBook->no = $data['no'];
            $priceBook->status = $data['status'];
            $priceBook->save();
        }
        return response()->json([
            'success' => true,
            'message' => 'hoàn tất'
        ]);
    }

    public function getItemsListData($request)
    {
        $invetory =  DB::table($this->dataTable)->orderBy('no');
        $invetory = $invetory->get();
        $invetory = json_decode(json_encode($invetory), true);
        $invetory = (array) json_decode(json_encode($invetory), false);
        return $invetory;
    }
}

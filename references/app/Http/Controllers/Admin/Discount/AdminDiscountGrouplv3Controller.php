<?php

namespace App\Http\Controllers\Admin\Discount;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

use Validator;
use App\Models\PostModel;

use App\Http\Controllers\Admin\General\AdminContentManeger;
use App\Models\DiscountGroupModel;
use App\Models\DiscountModel;
use Illuminate\Support\Facades\Log;

class AdminDiscountGrouplv3Controller extends AdminContentManeger
{

    function __construct()
    {
        //object item
        $this->dataTable = 'discounts';
        //label table
        $this->labelSession = 'Discount-grouplv3';
        //label route
        $this->labelRoute = 'discount-grouplv3';
        //label model
        $this->labelModel = 'discount-grouplv3';
        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/post';
        $this->imagesDir['standard'] = 'upload/images/post/standard';
        $this->imagesDir['thumb'] = 'upload/images/post/thumb';

        $this->validRequest = array(
            'name' => 'required|max:512',
            'value' => 'numeric',
            'value_type' => 'required|in:rate,value',
            'condition' => 'numeric',
            'productlv3' => 'required',
        );
        
        if (request('value_type') === 'rate') {
            $this->validRequest['value'] .= '|nullable|between:0,100';
        }
        
        if (request('value_type') === 'value') {
            $this->validRequest['value'] .= '|required|gt:0';
        }
        //search field
        $this->search_field = 'name';
        $this->sortColumnArray = ['name', 'value'];
        // groups id column
        $this->groupcolumnArray = array(
            'lv1' => 'id_post_lv1',
            'lv2' => 'id_post_lv2',
            'lv3' => 'id_post_lv3',

        );

        // view name space
        $this->view = array();
        $this->view['dir'] = 'discount_grouplv3';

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
        $menu['name_lv1'] = 'discount';
        $menu['name_lv2'] = 'discount-grouplv3';

        //share
        view::share([
            'menu' => $menu,
            'labelRoute' => $this->labelRoute,
            'labelModel' => $this->labelModel,
            'imagesDir' => $this->imagesDir,
            'groupcolumnArray' => $this->groupcolumnArray,
        ]);
    }
    public function index(Request $request)
    {
        $this->static['css'][] = '/assets/admin/css/list_items.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Danh sách chiết khấu chi tiết theo nhóm hàng';
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);

        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        $groupListItems = array_filter($listItems, function ($item) {
            return $item->type === 'group';
        });

        return view('admin.pages.' . $this->view['dir'] . '.index', [
            'pageInfo' => $pageInfo,
            'listConfig' => $listConfig,
            'listItems' => $groupListItems,
            'paging' => $paging,
            'static' => $this->static,
        ]);
    }
    public function create()
    {
        $this->static['css'][] = '/assets/admin/css/modify_item.css';
        $pageInfo = array();
        $pageInfo['header'] = 'Khởi tạo chiết khấu chi tiêt';
        $groupLv3s = DB::table('product_lv3s')->select('title','id','id_kiotviet','id_kiotviet_lv1','id_kiotviet_lv2')->get();
        return view('admin.pages.' . $this->view['dir'] . '.create', [
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'groupLv3s' => $groupLv3s,
        ]);
    }
    public function store(request $request)
    {
        $validData = Validator::make($request->all(), $this->validRequest);
        if (!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);
        $item = new DiscountModel();
        $item->name = $request->name;
        $item->type = "group";
        $item->value_type = $request->value_type;
        // $item->condition = $request->condition;
        $item->condition = 1;
        $item->value = $request->value;
        if ($request->status) {
            $item->status = 'active';
        } else {
            $item->status = 'unactive';
        }
        $item->save();

        $itemGroup = new DiscountGroupModel();
        $itemGroup->discount_id = $item->id;
        $itemGroup->product_lv3_id= $request->productlv3;
        $itemGroup->save();

        if ($item->save()) {
            $responseData["item"] = DB::table($this->dataTable)->where("id", $item->id)->first();
            $responseData["link"]["detail"] = route('admin.' . $this->labelRoute . '.edit', ['id' => $responseData["item"]->id]);
            $responseData["link"]["list"] = route('admin.' . $this->labelRoute . '.index');
        }
        return response()->json($responseData);
    }
    public function edit($id)
    {
        $item = DB::table($this->dataTable)->where('id', $id)->first();
        if (!$item) {
            return redirect()->route("admin." . $this->labelRoute . ".index");
        }

        $this->static['css'][] = '/assets/admin/css/modify_item.css';
        $pageInfo = array();
        $pageInfo['header'] = 'Chỉnh sửa chiết khấu chi tiêt';
        $groupLv3s = DB::table('product_lv3s')->select('title','id','id_kiotviet','id_kiotviet_lv1','id_kiotviet_lv2')->get();
        return view('admin.pages.' . $this->view['dir'] . '.edit', [
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'item' => $item,
            'groupLv3s' => $groupLv3s,
        ]);
    }
    public function modify(request $request, $id)
    {
        $validData = Validator::make($request->all(), $this->validRequest);
        if (!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);
        $item = DiscountModel::where('id', $id)->first();
        if (!$item) {
            return redirect()->route("admin." . $this->labelRoute . ".index");
        }

        $item->name = $request->name;
        $item->type = "group";
        $item->value_type = $request->value_type;
        // $item->condition = $request->condition;
        $item->condition = 1;
        $item->value = $request->value;
        if ($request->status) {
            $item->status = 'active';
        } else {
            $item->status = 'unactive';
        }
        $item->save();
        $itemGroup = new DiscountGroupModel();
        $itemGroup = DiscountGroupModel::where('discount_id', $id)->first();
        $itemGroup->product_lv3_id = $request->productlv3;
        $itemGroup->save();

        if ($item->save()) {
            $responseData["item"] = DB::table($this->dataTable)->where("id", $item->id)->first();
            $responseData["link"]["detail"] = route('admin.' . $this->labelRoute . '.edit', ['id' => $responseData["item"]->id]);
            $responseData["link"]["list"] = route('admin.' . $this->labelRoute . '.index');
        }


        return response()->json($responseData);
    }
    public function destroyList(Request $request)
    {
        $item_arr = explode("|", $request->id);
        if (count($item_arr) > 0) {
            foreach ($item_arr as $id) {
                // $this->checkAndDeleteImage($id);
                $discountGroupitem = DB::table("discount_groups")->where('discount_id', $id)->delete();
                $item = DB::table($this->dataTable)->where('id', $id)->delete();
            }
        }
        //set field filter column
        $responseData = $this->ajaxItemsDataArray($request);
        return response()->json($responseData);
    }
    public function filterData(Request $request){
        //reset page to 1
        $request->session()->forget($this->labelSession.'ListItems.active_page');
        //set actived page
        if(isset($request->active_page)){
            $active_page = (int) $request->active_page;
            $request->session()->put($this->labelSession.'ListItems.active_page',$active_page);
        }
        //set limit items per page
        if(isset($request->limit)){
            $limit = (int) $request->limit;
            $request->session()->put($this->labelSession.'ListItems.limit',$limit);
        }
        //set keyword
        if(isset($request->keyword_search)){
            if(isset($request->keyword)){
                $keyword = $request->keyword;
                $request->session()->put($this->labelSession.'ListItems.keyword',$keyword);
            }
            else{
                $request->session()->forget($this->labelSession.'ListItems.keyword');
            }
        }

        //set field sort data
        if(isset($request->sortColumn)){
            if(in_array($request->sortColumn,$this->sortColumnArray)){
                $request->session()->forget($this->labelSession.'ListItems.sort');
                if($request->sortValue == "asc" || $request->sortValue == "desc"){
                    $sortColumn = $request->sortColumn;
                    $sortValue = $request->sortValue;
                    $request->session()->put($this->labelSession.'ListItems.sort.'.$request->sortColumn,$sortValue);
                }
            }
        }
        // set field filter group column
        if(isset($request->groups)){
            $request->session()->forget($this->labelSession.'ListItems.group');
            $group_arr = json_decode($request->groups);
            foreach($group_arr as $label => $value){
                if($value)
                    $request->session()->put($this->labelSession.'ListItems.group.'.$label,$value);
            }

        }
        $responseData = $this->ajaxItemsDataArray($request);
        return response()->json($responseData);

    }
    protected function ajaxItemsDataArray($request){
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        $groupListItems = array_filter($listItems, function ($item) {
            return $item->type === 'group';
        });
        //response HTML
        $responseData['html'] = view('admin.components.'. $this->view['dir'].'.list_data_board',[
            'listConfig'=>$listConfig,
            'listItems'=> $groupListItems,
            'paging' => $paging
        ])->render();

        return $responseData;
    }
}

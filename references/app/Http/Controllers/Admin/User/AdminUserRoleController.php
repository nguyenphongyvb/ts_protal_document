<?php

namespace App\Http\Controllers\Admin\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

use Validator;
use App\Models\UserRoleModel;


use App\Http\Controllers\Admin\General\AdminContentManeger;

class AdminUserRoleController extends AdminContentManeger
{

    function __construct(){
        //object item
        $this->dataTable = 'user_roles';
        //label table
        $this->labelSession = 'UserRole';
        //label route
        $this->labelRoute = 'user-role';
        //label model
        $this->labelModel ='user_role';
        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/user_role';
        $this->imagesDir['standard'] = 'upload/images/user_role/standard';
        $this->imagesDir['thumb'] = 'upload/images/user_role/thumb';

        $this->validRequest = array(
            'name' => 'required|unique:user_roles|max:255',
            'no' => 'integer|digits_between:1,11|nullable',
        );

        //search field
        $this->search_field = 'name';
        $this->sortColumnArray = ['no','name'];
        // view name space
        $this->view = array();
        $this->view['dir'] = 'user_role';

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
        $menu['name_lv1'] = 'user';
        $menu['name_lv2'] = 'user_role';

        //share
        view::share([
            'menu'=>$menu,
            'labelRoute'=>$this->labelRoute,
            'labelModel'=>$this->labelModel,
            'imagesDir'=>$this->imagesDir,
        ]);

    }
    public function index(Request $request){
        $this->static['css'][] = '/assets/admin/css/list_items.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Thêm Vai Trò Người Dùng';

        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);

        return view('admin.pages.'. $this->view['dir'].'.index',[
            'pageInfo' => $pageInfo,
            'listConfig' => $listConfig,
            'listItems'=> $listItems,
            'paging' => $paging,
            'static' => $this->static,
        ]);
    }
    public function create(){
        $this->static['css'][] = '/assets/admin/css/modify_item.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Thêm Vai Trò Người Dùng';

        $permissions = DB::table('user_permissions')->get();

        return view('admin.pages.'. $this->view['dir'].'.create',[
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'permissions'=>$permissions,

        ]);
    }
    public function store(Request $request){
        $validData = Validator::make($request->all(),$this->validRequest);
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $item = array();
        //permissions
        $item['permissions'] = ($request->permissions)?json_encode($request->permissions):null;
        $item['name'] = $request->name;
        $item['no'] = $request->no;
        $item['description'] = $request->description;
        $item['status'] = ($request->status)? 1 : 0;
        $item['created_at'] = date('Y-m-d H:i:s');

        if(DB::table($this->dataTable)->insert($item)){
            $responseData["item"] = DB::table($this->dataTable)->where("name",$item['name'])->first();

            $responseData["link"]["detail"] = route('admin.'.$this->labelRoute.'.edit',['id'=> $responseData["item"]->id]);
            $responseData["link"]["list"] = route('admin.'.$this->labelRoute.'.index');
        }
        return response()->json($responseData);
    }
    public function edit($id){
        $item = DB::table($this->dataTable)->where('id',$id)->first();
        if(!$item){
            return redirect()->route("admin.".$this->labelRoute.".index");
        }

        $this->static['css'][] = '/assets/admin/css/modify_item.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Thêm Vai Trò Người Dùng';

        $permissions = DB::table('user_permissions')->get();

        return view('admin.pages.'. $this->view['dir'].'.edit',[
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'item' => $item,
            'permissions'=>$permissions,
        ]);
    }
    public function modify(Request $request,$id){

        $this->validRequest['name'] = 'required|unique:user_roles,name,'.$id.',id|max:255';

        $validData = Validator::make($request->all(),$this->validRequest);
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $check = DB::table($this->dataTable)->where('id',$id)->count();
        if(!$check){
            return redirect()->route("admin.".$this->labelRoute.".index");
        }

        $item = array();
        //permissions
        $item['permissions'] = ($request->permissions)?json_encode($request->permissions):null;
        $item['name'] = $request->name;
        $item['no'] = $request->no;
        $item['description'] = $request->description;
        $item['status'] = ($request->status)? 1 : 0;
        $item['updated_at'] = date('Y-m-d H:i:s');

        if(DB::table($this->dataTable)->where('id',$id)->update($item)){
            $responseData["item"] = DB::table($this->dataTable)->where("name",$item['name'])->first();

            $responseData["link"]["detail"] = route('admin.'.$this->labelRoute.'.edit',['id'=> $responseData["item"]->id]);
            $responseData["link"]["list"] = route('admin.'.$this->labelRoute.'.index');
        }
        return response()->json($responseData);
    }

    public function destroyList(Request $request){
        $item_arr = explode("|", $request->id);
        if(count($item_arr) > 0){
            foreach($item_arr as $id){
                // $this->checkAndDeleteImage($id);
                $item = DB::table($this->dataTable)->where('id',$id)->delete();
            }
        }
        //set field filter column
        $responseData = $this->ajaxItemsDataArray($request);
        return response()->json($responseData);

    }
}

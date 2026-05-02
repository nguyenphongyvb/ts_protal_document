<?php

namespace App\Http\Controllers\Admin\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Hash;

use Validator;
use App\Models\UserModel;

use App\Http\Controllers\Admin\General\AdminContentManeger;

class AdminUserController extends AdminContentManeger
{

    function __construct(){
        //object item
        $this->dataTable = 'users';
        //label table
        $this->labelSession = 'userManagement';
        //label route
        $this->labelRoute = 'user';
        //label model
        $this->labelModel ='user';
        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/user';
        $this->imagesDir['standard'] = 'upload/images/user/standard';
        $this->imagesDir['thumb'] = 'upload/images/user/thumb';

        $this->validRequest = array(
            'first_name' => 'required|max:255',
            'last_name'=>'required|max:255',
            'email' => 'required|unique:users|max:255',
            'password_confirmation' => 'required',
            'password' => 'required|min:6|confirmed',
            'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        );

        //search field
        $this->search_field = 'name';
        $this->sortColumnArray = ['id','name'];
        // view name space
        $this->view = array();
        $this->view['dir'] = 'user';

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
        $menu['name_lv2'] = 'user_management';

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
        $pageInfo['header'] = 'Danh sách thành viên';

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
        $pageInfo['header'] = 'Danh sách thành viên';

        $userRoles = DB::table('user_roles')->get();


        return view('admin.pages.'. $this->view['dir'].'.create',[
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'userRoles' => $userRoles,
        ]);
    }
    public function store(request $request){
        $validData = Validator::make($request->all(),$this->validRequest);
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $item = array();
        //image
        if(isset($request->image)){
            $item['image'] = $this->uploadImage($request->image, $this->imagesDir['original']);
            $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
            $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
        }

        $item['last_name'] = $request->last_name;
        $item['first_name'] = $request->first_name;
        $item['name'] = $request->last_name.' '.$request->first_name;
        $item['email'] = $request->email;
        $item['phone'] = $request->phone;
        $item['gender'] = $request->gender;
        $item['birthday'] = $request->birthday;
        $item['occupation'] = $request->occupation;
        $item['company'] = $request->company;
        if(isset($request->password))
            $item['password'] = Hash::make($request->password);

        $item['roles'] = ($request->roles)?json_encode($request->roles):null;
        $item['actived'] = ($request->actived)? 1 : 0;

        $item['source'] = 'website';
        $item['created_at'] = date('Y-m-d H:i:s');

        if(DB::table($this->dataTable)->insert($item)){

            $responseData["item"] = DB::table($this->dataTable)->where("email",$item['email'])->first();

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
        $pageInfo['header'] = 'Danh sách thành viên';

        $userRoles = DB::table('user_roles')->get();

        return view('admin.pages.'. $this->view['dir'].'.edit',[
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'item' => $item,
            'userRoles' => $userRoles,
        ]);
    }
    public function modify(request $request,$id){

        $this->validRequest = array(
            'first_name' => 'required|max:255',
            'last_name'=>'required|max:255',
            'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        );
        if($request->change_password){
            $this->validRequest['password_confirmation'] = 'required';
            $this->validRequest['password'] = 'required|min:6|confirmed';
        }

        $validData = Validator::make($request->all(),$this->validRequest);
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $check = DB::table($this->dataTable)->where('id',$id)->count();
        if(!$check){
            return redirect()->route("admin.".$this->labelRoute.".index");
        }

        $item = array();
        //no_photo
        if($request->no_photo){
            $this->checkAndDeleteImage($id);
            $item['image'] = null;
        }
        //add image
        if(isset($request->image)){
            //delete old
            $this->checkAndDeleteImage($id);
            //upload new
            $item['image'] = $this->uploadImage($request->image, $this->imagesDir['original']);
            $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
            $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
        }

        $item['last_name'] = $request->last_name;
        $item['first_name'] = $request->first_name;
        $item['name'] = $request->last_name.' '.$request->first_name;
        $item['phone'] = $request->phone;
        $item['gender'] = $request->gender;
        $item['birthday'] = $request->birthday;
        $item['occupation'] = $request->occupation;
        $item['company'] = $request->company;
        if($request->change_password){
            if(isset($request->password))
                $item['password'] = Hash::make($request->password);
        }
        $item['roles'] = ($request->roles)?json_encode($request->roles):null;
        $item['actived'] = ($request->actived)? 1 : 0;

        $item['updated_at'] = date('Y-m-d H:i:s');

        if(DB::table($this->dataTable)->where('id',$id)->update($item)){
            $responseData["item"] = DB::table($this->dataTable)->where('id',$id)->first();

            $responseData["link"]["detail"] = route('admin.'.$this->labelRoute.'.edit',['id'=> $responseData["item"]->id]);
            $responseData["link"]["list"] = route('admin.'.$this->labelRoute.'.index');
        }
        return response()->json($responseData);
    }
    public function destroyList(Request $request){
        $item_arr = explode("|", $request->id);
        if(count($item_arr) > 0){
            foreach($item_arr as $id){
                $this->checkAndDeleteImage($id);
                $item = DB::table($this->dataTable)->where('id',$id)->delete();
            }
        }
        //set field filter column
        $responseData = $this->ajaxItemsDataArray($request);
        return response()->json($responseData);

    }

}

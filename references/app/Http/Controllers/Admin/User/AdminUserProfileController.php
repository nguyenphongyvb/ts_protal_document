<?php

namespace App\Http\Controllers\Admin\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

use Validator;
use App\Models\UserModel;

use App\Http\Controllers\Admin\General\AdminContentManeger;

class AdminUserProfileController extends AdminContentManeger
{

    function __construct(){
        //object item
        $this->dataTable = 'users';
        //label table
        $this->labelSession = 'userProfile';
        //label route
        $this->labelRoute = 'user-profile';
        //label model
        $this->labelModel ='user_profile';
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
        $this->view['dir'] = 'user_profile';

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
        $menu['name_lv2'] = 'user_profile';

        //share
        view::share([
            'menu'=>$menu,
            'labelRoute'=>$this->labelRoute,
            'labelModel'=>$this->labelModel,
            'imagesDir'=>$this->imagesDir,
        ]);

    }

    public function edit(){
        if(!Auth::check())
            return redirect()->route("auth.login.index");

        $id = Auth::id();
        $item = DB::table($this->dataTable)->where('id',$id)->first();
        if(!$item){
            return redirect()->route("admin.deskboard");
        }
        $this->static['css'][] = '/assets/admin/css/modify_item.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Chỉnh sửa thông tin thành viên';

        return view('admin.pages.'. $this->view['dir'].'.edit',[
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'item' => $item,
        ]);
    }

    public function modify(request $request){
        if(!Auth::check())
            return redirect()->route("admin.deskboard");
        $id = Auth::id();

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
            return redirect()->route("admin.deskboard");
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

        $item['updated_at'] = date('Y-m-d H:i:s');

        if(DB::table($this->dataTable)->where('id',$id)->update($item)){
            $responseData["item"] = DB::table($this->dataTable)->where('id',$id)->first();

            $responseData["link"]["detail"] = route('admin.'.$this->labelRoute.'.edit');
            $responseData["link"]["list"] = route('admin.deskboard');
        }
        return response()->json($responseData);
    }

}

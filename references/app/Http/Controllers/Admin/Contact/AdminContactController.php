<?php

namespace App\Http\Controllers\Admin\Contact;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

use Validator;
use App\Models\ContactModel;

use App\Http\Controllers\Admin\General\AdminContentManeger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AdminContactController extends AdminContentManeger
{

    function __construct(){
        //object item
        $this->dataTable = 'contacts';
        //label table
        $this->labelSession = 'Contact';
        //label route
        $this->labelRoute = 'contact';
        //label model
        $this->labelModel ='contact';
        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/contact';
        $this->imagesDir['standard'] = 'upload/images/contact/standard';
        $this->imagesDir['thumb'] = 'upload/images/contact/thumb';

        $this->validRequest = array(
            'name' => 'required | max:512',
            'slogan' => 'max:512',
            'tin' => 'max:512',
            'email' => 'max:512',
            'sale_phone' => 'max:512',
            'sale_phone1' => 'max:512',
            'sale_phone2' => 'max:512',
            'sale_phone3' => 'max:512',
            'service_phone' => 'max:512',
            'support_phone' => 'max:512',
            'priceRegulations' => 'max:512',
            'address' => 'max:512',
            'fanpage' => 'max:512',

            'logo' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'sub_logo' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        );

        //search field
        $this->search_field = 'name';
        $this->sortColumnArray = ['no','name','status'];
        // groups id column
        $this->groupcolumnArray = array(
                                );

        // view name space
        $this->view = array();
        $this->view['dir'] = 'contact';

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
        $menu['name_lv1'] = 'company';
        $menu['name_lv2'] = 'contact_detail';

        //share
        view::share([
            'menu'=>$menu,
            'labelRoute'=>$this->labelRoute,
            'labelModel'=>$this->labelModel,
            'imagesDir'=>$this->imagesDir,
            'groupcolumnArray' => $this->groupcolumnArray,
        ]);

    }

    public function create(){
        $item = DB::table($this->dataTable)->first();
        if(!$item){
            $item = new ContactModel;
        }
        $this->static['css'][] = '/assets/admin/css/modify_item.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Chỉnh sửa thông tin công ty';

        return view('admin.pages.'. $this->view['dir'].'.create',[
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'item' => $item,

        ]);
    }

    public function store(request $request){
        $validData = Validator::make($request->all(),$this->validRequest);
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $item = array();

        $contact = DB::table($this->dataTable)->first();
        if($contact){
            $id = $contact->id;
        }

        if($contact){
            //no_logo
            if($request->no_logo){
                $this->checkAndDeleteImage($id,'logo');
                $item['logo'] = null;
            }
            //no_sub_logo
            if($request->no_sub_logo){
                $this->checkAndDeleteImage($id,'sub_logo');
                $item['sub_logo'] = null;
            }
        }

        //add image
        if(isset($request->logo)){
            if($contact){
                //delete old
                $this->checkAndDeleteImage($id,'logo');
            }
            //upload new
            $imageName = $this->changelink($request->name."-logo");
            $item['logo'] = $this->uploadImage($request->logo, $this->imagesDir['original'], $imageName);
            $this->uploadThumb($item['logo'],$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
            $this->uploadThumb($item['logo'],$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
        }
        //add image
        if(isset($request->sub_logo)){
            if($contact){
                //delete old
                $this->checkAndDeleteImage($id,'sub_logo');
            }
            //upload new
            $imageName = $this->changelink($request->name."-sub-logo");
            $item['sub_logo'] = $this->uploadImage($request->sub_logo, $this->imagesDir['original'], $imageName);
            $this->uploadThumb($item['sub_logo'],$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
            $this->uploadThumb($item['sub_logo'],$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
        }
        $item['name'] = $request->name;
        $item['slogan'] = $request->slogan;
        $item['tin'] = $request->tin;
        $item['content'] = $request->content;
        $item['email'] = $request->email;
        $item['sale_phone'] = $request->sale_phone;
        $item['sale_phone1'] = $request->sale_phone1;
        $item['sale_phone2'] = $request->sale_phone2;
        $item['sale_phone3'] = $request->sale_phone3;
        $item['service_phone'] = $request->service_phone;
        $item['support_phone'] = $request->support_phone;
        $item['priceRegulations'] = $request->priceRegulations;
        $item['address'] = $request->address;
        $item['fanpage'] = $request->fanpage;

        if($contact){
            $item['updated_at'] = date('Y-m-d H:i:s');
        }
        else{
            $item['created_at'] = date('Y-m-d H:i:s');
        }


        if($contact){
            DB::table($this->dataTable)->where('id',$id)->update($item);
        }else{
            DB::table($this->dataTable)->insert($item);
        }

        $responseData["link"]["detail"] = route('admin.'.$this->labelRoute.'.create');
        $value = Cache::get('contact');
        Log::info($value);
        if ($value !== null) {
            Cache::forget('contact');
        }
        return response()->json($responseData);
    }

}

<?php

namespace App\Http\Controllers\Admin\Post;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

use Validator;
use App\Models\PostModel;

use App\Http\Controllers\Admin\General\AdminContentManeger;

class AdminPostController extends AdminContentManeger
{

    function __construct(){
        //object item
        $this->dataTable = 'posts';
        //label table
        $this->labelSession = 'Post';
        //label route
        $this->labelRoute = 'post';
        //label model
        $this->labelModel ='post';
        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/post';
        $this->imagesDir['standard'] = 'upload/images/post/standard';
        $this->imagesDir['thumb'] = 'upload/images/post/thumb';

        $this->validRequest = array(
            'title' => 'required | max:512',
            'slug' => 'max:512',
            'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'no' => 'numeric|digits_between:1,11',

        );

        //search field
        $this->search_field = 'title';
        $this->sortColumnArray = ['no','title','status'];
        // groups id column
        $this->groupcolumnArray = array(
                                    'lv1'=>'id_post_lv1',
                                    'lv2'=>'id_post_lv2',
                                    'lv3'=>'id_post_lv3',

                                );

        // view name space
        $this->view = array();
        $this->view['dir'] = 'post';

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
        $menu['name_lv1'] = 'post';
        $menu['name_lv2'] = 'post_detail';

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
        $pageInfo['header'] = 'Danh sách tin tức chi tiêt';
        $groupLv1s = DB::table('post_lv1s')->select('title','id')->get();
        $groupLv2s = DB::table('post_lv2s')->select('title','id','id_post_lv1')->get();
        $groupLv3s = DB::table('post_lv3s')->select('title','id','id_post_lv2')->get();
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);

        return view('admin.pages.'. $this->view['dir'].'.index',[
            'pageInfo' => $pageInfo,
            'groupLv1s' => $groupLv1s,
            'groupLv2s' => $groupLv2s,
            'groupLv3s' => $groupLv3s,

            'listConfig' => $listConfig,
            'listItems'=> $listItems,
            'paging' => $paging,
            'static' => $this->static,
        ]);
    }
    public function create(){
        $this->static['css'][] = '/assets/admin/css/modify_item.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Khởi tạo tin tức chi tiêt';
        $groupLv1s = DB::table('post_lv1s')->select('title','id')->get();
        $groupLv2s = DB::table('post_lv2s')->select('title','id','id_post_lv1')->get();
        $groupLv3s = DB::table('post_lv3s')->select('title','id','id_post_lv2')->get();


        return view('admin.pages.'. $this->view['dir'].'.create',[
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'groupLv1s' => $groupLv1s,
            'groupLv2s' => $groupLv2s,
            'groupLv3s' => $groupLv3s,
        ]);
    }
    public function store(request $request){
        $validData = Validator::make($request->all(),$this->validRequest);
        if(!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $item = array();

        //image
        if(isset($request->image)){
            $imageName = $this->changelink($request->title);
            $item['image'] = $this->uploadImage($request->image, $this->imagesDir['original'], $imageName);
            $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
            $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
        }

        $item['id_post_lv1'] = $request->group_lv1;
        $item['id_post_lv2'] = $request->group_lv2;
        $item['id_post_lv3'] = $request->group_lv3;

        $item['no'] = $request->no;
        $item['title'] = $request->title;

        if($request->slug)
            $item['slug'] = $this->changelink($request->slug);
        else
            $item['slug'] = $this->changelink($request->title);
        //check
        $check = 1;
        $slug = $item['slug'];
        while($check > 0){
            $check = DB::table($this->dataTable)->where('slug',$slug)->count();
            if($check>0)
                $slug = $item['slug'].'-'.rand(100,999);
            else
                $item['slug'] = $slug;
        }

        $item['description'] = $request->description;
        $item['meta_title'] = $request->meta_title;
        $item['meta_keywords'] = $request->meta_keywords;
        $item['meta_description'] = $request->meta_description;
        $item['content'] = $request->content;
        $item['author'] = (isset($request->author)) ? $request->author : null;

        $item['status'] = ($request->status)? 1 : 0;
        $item['created_at'] = date('Y-m-d H:i:s');

        if(DB::table($this->dataTable)->insert($item)){
            $responseData["item"] = DB::table($this->dataTable)->where("slug",$item['slug'])->first();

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
        $pageInfo['header'] = 'Chỉnh sửa tin tức chi tiêt';

        $groupLv1s = DB::table('post_lv1s')->select('title','id')->get();
        $groupLv2s = DB::table('post_lv2s')->select('title','id','id_post_lv1')->get();
        $groupLv3s = DB::table('post_lv3s')->select('title','id','id_post_lv2')->get();
        $webLinkItem = route('front.article.detail',['slug' => $item->slug]);


        return view('admin.pages.'. $this->view['dir'].'.edit',[
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'item' => $item,
            'groupLv1s' => $groupLv1s,
            'groupLv2s' => $groupLv2s,
            'groupLv3s' => $groupLv3s,
            'webLinkItem' => $webLinkItem,

        ]);
    }
    public function modify(request $request,$id){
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
            $imageName = $this->changelink($request->title);
            $item['image'] = $this->uploadImage($request->image, $this->imagesDir['original'], $imageName);
            $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
            $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
        }

        $item['id_post_lv1'] = $request->group_lv1;
        $item['id_post_lv2'] = $request->group_lv2;
        $item['id_post_lv3'] = $request->group_lv3;

        $item['no'] = $request->no;
        $item['title'] = $request->title;

        if($request->slug)
            $item['slug'] = $this->changelink($request->slug);
        else
            $item['slug'] = $this->changelink($request->title);
        //check
        $check = 1;
        $slug = $item['slug'];
        while($check > 0){
            $check = DB::table($this->dataTable)
                            ->where('id','!=',$id)
                            ->where('slug',$slug)
                            ->count();
            if($check>0)
                $slug = $item['slug'].'-'.rand(100,999);
            else
                $item['slug'] = $slug;
        }

        $item['description'] = $request->description;
        $item['meta_title'] = $request->meta_title;
        $item['meta_keywords'] = $request->meta_keywords;
        $item['meta_description'] = $request->meta_description;
        $item['content'] = $request->content;

        $item['status'] = ($request->status)? 1 : 0;
        $item['author'] = (isset($request->author)) ? $request->author : null;
        $item['updated_at'] = date('Y-m-d H:i:s');

        if(DB::table($this->dataTable)->where('id',$id)->update($item)){
            $responseData["item"] = DB::table($this->dataTable)->where("slug",$item['slug'])->first();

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

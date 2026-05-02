<?php

namespace App\Http\Controllers\Admin\ProductKiot;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

use Validator;

use App\Models\ProductLv1Model;

use App\Models\ProductModel;
use App\Models\ProductAttributeModel;
use App\Models\ProductInventoryModel;
use App\Models\ProductUnitModel;
use App\Models\ProductBrandModel;


use App\Api\KiotViet\KiotProduct;

use App\Http\Controllers\Admin\General\AdminContentManeger;
use App\Models\PostModel;
use App\Models\PostRealtionToProductModel;
use App\Models\TaxProductsModel;
use App\Services\ProductContent\generateContent;
use Illuminate\Support\Facades\Log;

class AdminProductController extends AdminContentManeger
{
    protected $generatecontent;
    function __construct()
    {
        //object item
        $this->dataTable = 'products';
        //label table
        $this->labelSession = 'Product';
        //label route
        $this->labelRoute = 'product';
        //label model
        $this->labelModel = 'product';
        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/product';
        $this->imagesDir['standard'] = 'upload/images/product/standard';
        $this->imagesDir['thumb'] = 'upload/images/product/thumb';

        $this->validRequest = array(
            'title' => 'required | max:512',
            'code_kiotviet' => 'required | max:50',
            'bar_code' => 'max:50',
            'no' => 'numeric|digits_between:1,11',
            'slug' => 'max:512',
            'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'description' => 'max:1000',
            'meta_description' => 'max:160',
            'meta_title' => 'max:60'
        );

        //search field
        $this->search_field = 'title';
        $this->sortColumnArray = ['no', 'title', 'status'];

        // groups id column
        $this->groupcolumnArray = array(
            'lv1' => 'id_kiotviet_lv1',
            'lv2' => 'id_kiotviet_lv2',
            'lv3' => 'id_kiotviet_lv3',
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
        $menu['name_lv2'] = 'product_detail';
        //share
        view::share([
            'menu' => $menu,
            'labelRoute' => $this->labelRoute,
            'labelModel' => $this->labelModel,
            'imagesDir' => $this->imagesDir,
            'groupcolumnArray' => $this->groupcolumnArray,
        ]);
        $this->generatecontent = new generateContent();
    }
    public function index(Request $request)
    {
        $this->static['css'][] = '/assets/admin/css/list_items.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Danh sách Sản phẩm chi tiết';
        $groupLv1s = DB::table('product_lv1s')->select('title', 'id_kiotviet')->get();
        $groupLv2s = DB::table('product_lv2s')->select('title', 'id_kiotviet', 'id_kiotviet_lv1')->get();
        $groupLv3s = DB::table('product_lv3s')->select('title', 'id_kiotviet', 'id_kiotviet_lv1', 'id_kiotviet_lv2')->get();
        $taxInfomations = TaxProductsModel::get();
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        foreach ($listItems as $listItem) {
            $textWarranty = "Liên hệ";
            $numMonth = $this->extractWarrantyValues($listItem->warranty)['month'];
            if ($numMonth == null || $numMonth == "null") {
                $textWarranty = "Liên Hệ";
            } elseif ($numMonth == "NOWA") {
                $textWarranty = "KO BH";
            } else {
                $textWarranty = $numMonth . " tháng";
            }
            $listItem->textLabelwarranty = $textWarranty;
        }

        return view('admin.pages.' . $this->view['dir'] . '.index', [
            'pageInfo' => $pageInfo,
            'groupLv1s' => $groupLv1s,
            'groupLv2s' => $groupLv2s,
            'groupLv3s' => $groupLv3s,

            'listConfig' => $listConfig,
            'listItems' => $listItems,
            'paging' => $paging,
            'static' => $this->static,
            'taxInfomations' => $taxInfomations
        ]);
    }
    public function create()
    {
        $this->static['css'][] = '/assets/admin/css/modify_item.css';
        $this->static['css'][] = '/assets/admin/css/product.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Tạo sản phẩm';
        $groupLv1s = DB::table('product_lv1s')->select('title', 'id_kiotviet')->get();
        $groupLv2s = DB::table('product_lv2s')->select('title', 'id_kiotviet', 'id_kiotviet_lv1')->get();
        $groupLv3s = DB::table('product_lv3s')->select('title', 'id_kiotviet', 'id_kiotviet_lv1', 'id_kiotviet_lv2')->get();

        return view('admin.pages.' . $this->view['dir'] . '.create', [
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'groupLv1s' => $groupLv1s,
            'groupLv2s' => $groupLv2s,
            'groupLv3s' => $groupLv3s,

        ]);
    }
    public function store(request $request)
    {
        if ($request->group_lv3) {
            $this->validRequest['group_lv3'] = 'numeric|exists:product_lv3s,id';
        }

        $validData = Validator::make($request->all(), $this->validRequest);
        if (!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        $item = new ProductModel;

        //image
        if (isset($request->image)) {
            $imageName = $this->changelink($request->title);
            $item->image = $this->uploadImage($request->image, $this->imagesDir['original'], $imageName);
            $this->uploadThumb($item->image, $this->imagesDir['original'], $this->imagesDir['standard'], 500, 500);
            $this->uploadThumb($item->image, $this->imagesDir['original'], $this->imagesDir['thumb'], 300, 300);
        }

        $item->id_product_lv1 = $request->group_lv1;
        $item->id_product_lv2 = $request->group_lv2;
        $item->id_product_lv3 = $request->group_lv3;

        $item->no = $request->no;
        $item->code = $request->code;
        $item->title = $request->title;
        $item->sku = $request->sku;
        $item->brand = $request->brand;

        if ($request->slug)
            $item->slug = $this->changelink($request->slug);
        else
            $item->slug = $this->changelink($request->title);
        //check
        $check = 1;
        $slug = $item->slug;
        while ($check > 0) {
            $check = DB::table($this->dataTable)->where('slug', $slug)->count();
            if ($check > 0)
                $slug = $item->slug . '-' . rand(100, 999);
            else
                $item->slug = $slug;
        }

        $item->description = $request->description;
        $item->status = ($request->status) ? 1 : 0;
        $item->save();

        $default = true;
        foreach ($request->units as $key => $unit) {
            if ($unit) {
                $unitBlock = new ProductUnitModel;
                $unitBlock->product_id = $item->id;
                $unitBlock->unit = ($request->units[$key] !== null) ? $request->units[$key] : null;
                $unitBlock->package = ($request->packages[$key] !== null) ? $request->packages[$key] : null;
                $unitBlock->cost_price = ($request->cost_prices[$key] !== null) ? $request->cost_prices[$key] : null;
                $unitBlock->wholesale_price = ($request->wholesale_prices[$key] !== null) ? $request->wholesale_prices[$key] : null;
                $unitBlock->retail_price = ($request->retail_prices[$key] !== null) ? $request->retail_prices[$key] : null;
                if ($default === true) {
                    $unitBlock->default = 1;
                    $default = false;
                }
                $unitBlock->save();
                unset($unitBlock);
            }
        }

        $responseData["item"] = $item;
        $responseData["link"]["detail"] = route('admin.' . $this->labelRoute . '.edit', ['id' => $responseData["item"]->id]);
        $responseData["link"]["list"] = route('admin.' . $this->labelRoute . '.index');
        return response()->json($responseData);
    }
    public function edit($id)
    {
        $item = DB::table($this->dataTable)->where('id', $id)->first();
        $tax_products = TaxProductsModel::get();
        $warrantyDay = $this->extractWarrantyValues($item->warranty);

        if (!$item) {
            return redirect()->route("admin." . $this->labelRoute . ".index");
        }


        $productKiotClass = new KiotProduct;
        $productKiot = $productKiotClass->getItemFromID($item->id_kiotviet);
        if (isset($productKiot['images'])) {
            $item->images_kiotviet = $productKiot['images'];
        }

        $this->static['css'][] = '/assets/admin/css/modify_item.css';
        $this->static['css'][] = '/assets/admin/css/product.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Sửa sản phẩm';

        $groupLv1s = DB::table('product_lv1s')->select('title', 'id_kiotviet')->get();
        $groupLv2s = DB::table('product_lv2s')->select('title', 'id_kiotviet', 'id_kiotviet_lv1')->get();
        $groupLv3s = DB::table('product_lv3s')->select('title', 'id_kiotviet', 'id_kiotviet_lv1', 'id_kiotviet_lv2')->get();
        $webLinkItem = route('front.product.detail', ['slug' => $item->slug]);
        $PostRelationArray = $this->getRelationPost($id);
        return view('admin.pages.' . $this->view['dir'] . '.edit', [
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'item' => $item,
            'groupLv1s' => $groupLv1s,
            'groupLv2s' => $groupLv2s,
            'groupLv3s' => $groupLv3s,
            'webLinkItem' => $webLinkItem,
            'tax_products' => $tax_products,
            'warrantyDay' => $warrantyDay,
            'relationPosts' => $PostRelationArray
        ]);
    }
    public function deleteRelationPost(Request $request)
    {
        $request->validate([
            'id_post' => 'required|integer',
            'id_product' => 'required|integer',
        ]);
        Log::info('log ok');
        $deleted = PostRealtionToProductModel::where('id_post', $request->id_post)
            ->where('id_product', $request->id_product)
            ->delete();

        return response()->json([
            'success' => $deleted > 0,
            'message' => $deleted ? 'Xóa thành công' : 'Không tìm thấy bản ghi'
        ]);
    }

    function getRelationPost($id)
    {
        $postRelationIds = PostRealtionToProductModel::where('id_product', $id)->get();
        $PostRelationArray = [];
        foreach ($postRelationIds as $postRelationId) {
            $Post = PostModel::where('id', $postRelationId->id_post)->first();
            $postObj = new \stdClass;
            $postObj->title = $Post->title;
            $postObj->id_post = $postRelationId->id_post;
            $postObj->id_product = $postRelationId->id_product;
            $link = env('CANONICAL_URL') . '/tin-tuc/' . $Post->slug;
            $postObj->link = $link;
            $PostRelationArray[] = $postObj;
        }
        return $PostRelationArray;
    }
    public function getRelations($id)
    {
        $relationPosts = $this->getRelationPost($id);
        return view('admin.components.product.relation_list', compact('relationPosts'));
    }

    public function addRelation(Request $request)
    {
        $postId = $request->input('post_id');
        $productId = $request->input('product_id');

        $exists = PostRealtionToProductModel::where('id_post', $postId)
            ->where('id_product', $productId)
            ->exists();

        if (!$exists) {
            $relation = new PostRealtionToProductModel();
            $relation->id_post = $postId;
            $relation->id_product = $productId;
            $relation->save();

            return response()->json([
                'success' => true,
                'message' => 'Relation đã được tạo'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Relation đã tồn tại'
        ]);
    }



    public function searchpost(Request $request)
    {
        $keyword = $request->input('q');
        $productId = $request->input('product_id');
        $postIsChecked = PostRealtionToProductModel::where('id_product', $productId)->pluck('id_post');
        Log::info($postIsChecked);
        $posts = PostModel::where('title', 'like', '%' . $keyword . '%')->whereNotIn('id', $postIsChecked)->get();
        $html = '<tr>
                        <th scope="col">Danh sách bài viết tìm thấy</th>
                    </tr>';
        foreach ($posts as $post) {
            $html .= '<tr>
                    <td>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="' . e($post->id) . '" id="post_' . e($post->id) . '">
                            <label class="form-check-label" for="post_' . e($post->id) . '">
                                ' . e($post->title) . '
                            </label>
                        </div>
                    </td>
                  </tr>';
        }
        return response($html);
    }


    public function modify(request $request, $id)
    {

        $validData = Validator::make($request->all(), $this->validRequest);
        if (!$validData->passes())
            return response()->json(['errors' => $validData->errors()]);

        if (strlen($request->description) < 350) {
            $errors['description'] = ['Trường mô tả ít nhất 350 ký tự'];
        }

        $check = DB::table($this->dataTable)->where('id', $id)->count();
        if (!$check) {
            return redirect()->route("admin." . $this->labelRoute . ".index");
        }

        $item = ProductModel::where('id', $id)->first();

        // //no_photo
        // if($request->no_photo){
        //     $this->checkAndDeleteImage($id);
        //     $item->image = null;
        // }
        // //add image
        // if(isset($request->image)){
        //     //delete old
        //     $this->checkAndDeleteImage($id);
        //     //upload new
        //     $imageName = $this->changelink($request->title);
        //     $item->image = $this->uploadImage($request->image, $this->imagesDir['original'], $imageName);
        //     $this->uploadThumb($item->image,$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
        //     $this->uploadThumb($item->image,$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
        // }

        $item->no = $request->no;
        $item->code_kiotviet = $request->code_kiotviet;
        $item->title = $request->title;
        $item->bar_code = $request->bar_code;
        $item->brand = $request->brand;

        if ($request->slug)
            $item->slug = $this->changelink($request->slug);
        else
            $item->slug  = $this->changelink($request->title);
        //check
        $check = 1;
        $slug = $item->slug;
        while ($check > 0) {
            $check = DB::table($this->dataTable)
                ->where('id', '!=', $id)
                ->where('slug', $slug)
                ->count();
            if ($check > 0)
                $slug = $item->slug . '-' . rand(100, 999);
            else
                $item->slug  = $slug;
        }

        $item->description = $request->description;
        $item->meta_title = $request->meta_title;
        $item->meta_keywords = $request->meta_keywords;
        $item->meta_description = $request->meta_description;
        $item->content = $request->content;
        $item->tax_product_code = $request->tax_product === 'null' ? null : $request->tax_product;
        $item->warranty = $request->modifiedWarranty === 'null' ? null : $request->modifiedWarranty;;
        $item->status = ($request->status) ? 1 : 0;
        $item->save();

        $responseData["item"] = DB::table($this->dataTable)->where("slug", $item['slug'])->first();
        $responseData["link"]["detail"] = route('admin.' . $this->labelRoute . '.edit', ['id' => $responseData["item"]->id]);
        $responseData["link"]["list"] = route('admin.' . $this->labelRoute . '.index');

        if (!empty($errors)) {
            return response()->json(['errors' => $errors]);
        }
        return response()->json($responseData);
    }
    public function destroyList(Request $request)
    {
        $item_arr = explode("|", $request->id);
        if (count($item_arr) > 0) {
            foreach ($item_arr as $id) {
                $this->checkAndDeleteImage($id);
                $item = DB::table($this->dataTable)->where('id', $id)->delete();
            }
        }
        //set field filter column
        $responseData = $this->ajaxItemsDataArray($request);
        return response()->json($responseData);
    }

    protected function ajaxItemsDataArray($request)
    {
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        $taxInfomations = TaxProductsModel::get();
        foreach ($listItems as $listItem) {
            $textWarranty = "Liên hệ";
            $numMonth = $this->extractWarrantyValues($listItem->warranty)['month'];
            if ($numMonth == null || $numMonth == "null") {
                $textWarranty = "Liên Hệ";
            } elseif ($numMonth == "NOWA") {
                $textWarranty = "KO BH";
            } else {
                $textWarranty = $numMonth . " tháng";
            }
            $listItem->textLabelwarranty = $textWarranty;
        }
        //response HTML
        $responseData['html'] = view('admin.components.' . $this->view['dir'] . '.list_data_board', [
            'listConfig' => $listConfig,
            'listItems' => $listItems,
            'paging' => $paging,
            'taxInfomations' => $taxInfomations
        ])->render();
        return $responseData;
    }

    public function getItemsListData($request)
    {
        //create new class model object
        $invetory =  DB::table($this->dataTable)
            ->whereNull('id_master_product')
            ->where("update_kiotviet", "!=", "outofdate");

        //group filter
        if ($request->groups) {
            foreach ($request->groups as $label => $group)
                $invetory = $invetory->where($this->groupcolumnArray[$label], $group);
        }

        //search
        if ($request->keyword) {
            $listId = $this->getListIdItems($request);
            $startPoint = ($request->active_page - 1) * $request->limit;

            $listId = array_slice($listId, $startPoint, $request->limit);

            $invetory = $invetory->whereIn($this->dataTable . '.id', $listId);
        } else {
            //skip items of previous pages
            $skipNumber = ($request->active_page - 1) * $request->limit;
            $invetory = $invetory->skip($skipNumber);

            //limit item onpage
            $invetory = $invetory->limit($request->limit);
        }

        //ordering priority of items
        if ($request->sorts) {
            foreach ($request->sorts as $column => $sort)
                if ($sort) {
                    $invetory = $invetory->orderBy($column, $sort);
                }
        }
        if (!$request->keyword) {
            $invetory = $invetory->orderBy("created_at", "desc");
        }


        //get object data of items
        $invetory = $invetory->get();
        $invetory = json_decode(json_encode($invetory), true);
        //sort result
        if (isset($listId)) {
            uasort($invetory, function ($a1, $a2) use ($listId) {
                $check1 = (int) array_search($a1['id'], $listId);
                $check2 = (int) array_search($a2['id'], $listId);

                if ($check2 > $check1)
                    return false;
                return true;
            });
        }
        $invetory = (array) json_decode(json_encode($invetory), false);

        foreach ($invetory as $keyItem => $item) {
            $productAttributes = ProductAttributeModel::select('value')->where('id_kiotviet_product', $item->id_kiotviet)->first();

            if ($productAttributes)
                $invetory[$keyItem]->attribute_value = $productAttributes->value;
            else
                $invetory[$keyItem]->attribute_value = Null;

            $productUnit = ProductUnitModel::select('unit', 'weight')->where('id_kiotviet_product', $item->id_kiotviet)->first();

            if ($productUnit)
                $invetory[$keyItem]->unit = $productUnit->unit;
            else
                $invetory[$keyItem]->attribute_value = Null;

            if ($productUnit)
                $invetory[$keyItem]->weight = $productUnit->weight;
            else
                $invetory[$keyItem]->weight = Null;

            $productInventory = ProductInventoryModel::select('on_hand')->where('id_kiotviet_product', $item->id_kiotviet)->first();

            if ($productInventory)
                $invetory[$keyItem]->on_hand = $productInventory->on_hand;
            else
                $invetory[$keyItem]->on_hand = Null;
        }
        return $invetory;
    }

    public function getPagingConfig($request)
    {
        //NUMBER VALUE
        if (isset($request->keyword)) {
            $listId = $this->getListIdItems($request);
        }
        //create new class model object
        $invetoryPaging =  DB::table($this->dataTable)
            ->whereNull('id_master_product')
            ->where("update_kiotviet", "!=", "outofdate");

        //groups filter
        if ($request->groups) {
            foreach ($request->groups as $label => $group)
                $invetoryPaging = $invetoryPaging->where($this->groupcolumnArray[$label], $group);
        }

        //search
        if (isset($listId)) {
            $invetoryPaging = $invetoryPaging->whereIn('id', $listId);
        }

        $totalItems = $invetoryPaging->count();
        $itemsperPage = $request->limit;
        $pagesperBlock = '5';
        $activePage = $request->active_page;

        $paging = $this->configPaging($totalItems, $itemsperPage, $activePage, $pagesperBlock);
        return $paging;
    }

    protected function getListIdItems($request)
    {
        //search
        $invetory_list =  DB::table($this->dataTable)
            ->whereNull('id_master_product')
            ->where("update_kiotviet", "!=", "outofdate");

        //group filter
        if ($request->groups) {
            foreach ($request->groups as $label => $group)
                $invetory_list = $invetory_list->where($this->groupcolumnArray[$label], $group);
        }

        $invetory_list = $invetory_list->select('id', $request->search_field)->get();

        $listId = $this->searchListId($request->keyword, $invetory_list, $request->search_field);
        return $listId;
    }
    public function modifyTaxproduct(Request $request)
    {
        if ($request->id) {
            $id_array = explode("-", $request->id);
            $tax_product_code = $request->tax_product_code;
            foreach ($id_array as $id) {
                $item = DB::table($this->dataTable)->where('id', $id)->first();
                $item = (array) $item;
                $item['tax_product_code'] = $tax_product_code;
                DB::table($this->dataTable)->where('id', $id)->update($item);
            }
            $responseData["status"] = "success";
        } else {
            $responseData["status"] = "no_items";
        }
        return response()->json($responseData);
    }

    public function modifyWarranty(Request $request)
    {
        if ($request->id) {
            $id_array = explode("-", $request->id);
            $warranty = $request->warranty;
            foreach ($id_array as $id) {
                $item = DB::table($this->dataTable)->where('id', $id)->first();
                $item = (array) $item;
                $item['warranty'] = $warranty;
                DB::table($this->dataTable)->where('id', $id)->update($item);
            }
            $textChange = "KO BH";
            if ($warranty === null || $warranty == "null") {
                $textChange = "Liên Hệ";
            } elseif ($warranty == "NOWA") {
                $textChange = "KO BH";
            } else {
                $textChange = $this->extractWarrantyValues($warranty)['month'] . "tháng";
            }
            $responseData["textChange"] = $textChange;
            $responseData["id"] = $request->id;
            $responseData["status"] = "success";
        } else {
            $responseData["status"] = "no_items";
        }
        return response()->json($responseData);
    }

    public function generateContent($id)
    {
        $content = $this->generatecontent->generate($id);
        return response()->json([
            'content' => $content
        ]);
    }
    public function generateContentFullProductNullContents()
    {
        $this->generatecontent->fullNullGenerateContents();
    }

    function extractWarrantyValues($str)
    {
        if ($str === null) {
            return array(
                'day' => null,
                'month' => null,
                'year' => null
            );
        }
        if ($str === "NOWA") {
            return array(
                'day' => "NOWA",
                'month' => "NOWA",
                'year' => "NOWA"
            );
        }
        $dIndex = strpos($str, 'D');
        $mIndex = strpos($str, 'M');
        $yIndex = strpos($str, 'Y');
        $eIndex = strpos($str, 'E');

        $day = substr($str, $dIndex + 1, $mIndex - $dIndex - 1);
        $month = substr($str, $mIndex + 1, $yIndex - $mIndex - 1);
        $year = substr($str, $yIndex + 1, $eIndex - $yIndex - 1);

        return array(
            'day' => $day,
            'month' => $month,
            'year' => $year
        );
    }
}

<?php

namespace App\Http\Controllers\Admin\ProductKiot;

use Maatwebsite\Excel\Facades\Excel;

use App\Api\KiotViet\KiotPriceBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;


use App\Http\Controllers\Admin\General\AdminContentManeger;
use App\Models\ProductModel;
use App\Services\KiotViet\KiotVietSyncProductPriceCustomService;
use Illuminate\Support\Facades\Log;
use App\Exports\EditCusTomPriceProductExport;
use App\Models\ProductLv1Model;
use App\Models\ProductLv2Model;
use App\Models\ProductLv3Model;

use App\Models\OptionModel;
use App\Jobs\KiotViet\CustomPriceImportStartProcess;

class AdminProductEditCustomPriceController extends AdminContentManeger
{
    protected $dataTable;
    protected $labelSession;
    protected $labelRoute;
    protected $labelModel;
    protected $validRequest;
    protected $search_field;
    protected $sortColumnArray;
    protected $groupcolumnArray;
    protected $view;
    protected $static;
    protected $productseditcustomprice;
    protected $KiotVietSyncProductPriceCustomService;
    protected $checkRequestDomIsEnd = false;
    function __construct()
    {
        $this->dataTable = 'custom_price';
        $this->labelSession = 'Producteditcustomprice';
        $this->labelRoute = 'producteditcustomprice';
        $this->labelModel = 'producteditcustomprice';

        $this->validRequest = array();

        $this->search_field = 'title';


        $this->groupcolumnArray = array(
            'lv1' => 'id_kiotviet_lv1',
            'lv2' => 'id_kiotviet_lv2',
            'lv3' => 'id_kiotviet_lv3',
        );

        $this->view = array();
        $this->view['dir'] = 'productseditcustomprice';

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
        $menu['name_lv2'] = 'product_custom_price_edit';
        //share
        view::share([
            'menu' => $menu,
            'labelRoute' => $this->labelRoute,
            'labelModel' => $this->labelModel,
            'groupcolumnArray' => $this->groupcolumnArray,
        ]);
    }

    public function index(Request $request)
    {
        $this->static['css'][] = '/assets/admin/css/list_items.css';
        $pageInfo = array();
        $pageInfo['header'] = 'Chỉnh sửa giá sản phẩm';
        $groupLv1s = DB::table('product_lv1s')->select('title', 'id_kiotviet')->get();
        $groupLv2s = DB::table('product_lv2s')->select('title', 'id_kiotviet', 'id_kiotviet_lv1')->get();
        $groupLv3s = DB::table('product_lv3s')->select('title', 'id_kiotviet', 'id_kiotviet_lv1', 'id_kiotviet_lv2')->get();
        $syncFileConfigValue = OptionModel::getValue('custom_price_import_file');

        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        return view('admin.pages.' . $this->view['dir'] . '.index', [
            'pageInfo' => $pageInfo,
            'groupLv1s' => $groupLv1s,
            'groupLv2s' => $groupLv2s,
            'groupLv3s' => $groupLv3s,
            'listConfig' => $listConfig,
            'listItems' => $listItems,
            'paging' => $paging,
            'static' => $this->static,
            'syncFileConfigValue' => $syncFileConfigValue
        ]);
    }
    public function syncMonitor(Request $request)
    {
        return response()->json(OptionModel::getValue('custom_price_import_file'));
    }

    protected function syncCustomProduct($customProduct)
    {
        $customProduct = (object) $customProduct;
        $customPrices = [];
        if (!$this->KiotVietSyncProductPriceCustomService) {
            $kiotSyncPrice = new KiotPriceBook();
            $this->KiotVietSyncProductPriceCustomService = new KiotVietSyncProductPriceCustomService($kiotSyncPrice);
        }
        $custom_base_price = null;
        $existSavedCustomCost = false;
        foreach ($customProduct->custom_prices as $custom_price) {
            $isProfit = ((float) $custom_price['price_value']) > 0;
            if ($isProfit) {
                $custom_price['price_unit'] = ceil($custom_price['price_unit'] / 100) * 100;
                if ($custom_price['id_kiotviet_book'] == "1000000") {
                    $custom_base_price = $custom_price;
                } else {
                    $customPrice = $this->KiotVietSyncProductPriceCustomService->pushProductPriceCustom(
                        $customProduct->id_kiotviet_product,
                        $custom_price,
                    );
                    if ($customPrice) {
                        $customPrice = $this->KiotVietSyncProductPriceCustomService->saveProductPriceCustom(
                            $customProduct->id_kiotviet_product,
                            $custom_price,
                            $existSavedCustomCost
                        );
                        $existSavedCustomCost = true;
                    }
                    $customPrices[$custom_price['id_kiotviet_book']] = !!$customPrice;
                }
            }
        }
        $customPrice = $this->KiotVietSyncProductPriceCustomService->pushProductPriceCustom(
            $customProduct->id_kiotviet_product,
            $custom_base_price
        );
        if ($customPrice) {
            $customPrice = $this->KiotVietSyncProductPriceCustomService->saveProductPriceCustom(
                $customProduct->id_kiotviet_product,
                $custom_base_price,
                $existSavedCustomCost
            );
            $existSavedCustomCost = true;
        }
        $customPrices[$custom_base_price['id_kiotviet_book']] = !!$customPrice;

        return [
            'id_kiotviet_product' => $customProduct->id_kiotviet_product,
            'custom_price' => $customPrices
        ];
    }

    public function syncPriceToKiot(Request $request)
    {
        $syncResult = $this->syncCustomProduct($request);
        return response()->json([
            'success' => true,
            'customProduct' => $syncResult,
        ]);
    }
    public function syncPriceToKiotProducts(Request $request)
    {
        $syncResults = [];
        foreach ($request->custom_products as $product) {
            $syncResults[] = $this->syncCustomProduct($product);
        }
        return response()->json([
            'success' => true,
            'customProduct' => $syncResults,
        ]);
    }


    public function downloadExcelCustomPrice(Request $request)
    {
        $groups = $request->session()->get($this->labelSession . 'ListItems.group');
        $productGroupID = null;
        $groupLvName = "";
        $groupLevel = 0;
        if (isset($groups['lv1'])) {
            $groupLv1 = ProductLv1Model::where('id_kiotviet', $groups['lv1'])->first();
            if ($groupLv1) {
                $productGroupID = $groups['lv1'];
                $groupLvName = "_{$groupLv1->slug}";
                $groupLevel++;
            }
            if (isset($groups['lv2'])) {
                $groupLv2 = ProductLv2Model::where('id_kiotviet', $groups['lv2'])->first();
                if ($groupLv2) {
                    $productGroupID = $groups['lv2'];
                    $groupLvName = "_{$groupLv2->slug}";
                    $groupLevel++;
                }
                if (isset($groups['lv3'])) {
                    $groupLv3 = ProductLv3Model::where('id_kiotviet', $groups['lv3'])->first();
                    if ($groupLv3) {
                        $productGroupID = $groups['lv3'];
                        $groupLvName = "_{$groupLv3->slug}";
                        $groupLevel++;
                    }
                }
            }
        }

        return Excel::download(new EditCusTomPriceProductExport($productGroupID, $groupLevel), "productpricesAdminCustom{$groupLvName}.xlsx");
    }
    public function uploadExcel(Request $request)
    {
        try {
            $file = $request->file('import_file');
            if (!$file->isValid()) {
                throw new \Exception('File tải lên không hợp lệ.');
            }
            if ($file->getSize() > 30 * 1024 * 1024) {
                throw new \Exception('File vượt dung lượng cho phép (30MB).');
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $allowExtensions = ['xlsx'];
            if (!in_array($extension, $allowExtensions)) {
                throw new \Exception('Chỉ chấp nhận file Excel');
            }

            $tempPath = $file->store('import_file/custom_price');

            $configName = 'custom_price_import_file';
            $configValues = OptionModel::getValue($configName);
            if ($configValues && !in_array($configValues->status, ['failed', 'done'])) {
                throw new \Exception('Có tiến trình khác đang chạy');
            }
            OptionModel::setValue(
                $configName,
                [
                    'status' => 'savedFile',
                    'totalProcesses' => 0,
                    'doneProcesses' => 0,
                    'failedProcesses' => 0,
                    'onRowProcesses' => 0,
                    'filePath' => $tempPath
                ],
                [
                    'description' => 'đồng bộ giá với kiot'
                ]
            );

            CustomPriceImportStartProcess::dispatch($configName);

            return response()->json([
                'message' => 'đã lưu file, chuẩn bị đồng bộ'
            ]);
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json([
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function getItemsListData($request)
    {
        //create new class model object
        $invetory =  ProductModel::with([
            'activeEditCustomPrices.priceBook',
            'unit',
            'invetories'
        ])
            ->where('update_kiotviet', '!=', 'outofdate')
            ->where('status', 1);
        //group filter
        if ($request->groups) {
            foreach ($request->groups as $label => $group) {
                $invetory = $invetory->where($this->groupcolumnArray[$label], $group);
            }
        }

        //search
        if ($request->keyword) {
            $listId = $this->getListIdItems($request);
            $startPoint = ($request->active_page - 1) * $request->limit;

            $listId = array_slice($listId, $startPoint, $request->limit);

            $invetory = $invetory->whereIn('id', $listId);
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
        return $invetory;
    }
    public function getPagingConfig($request)
    {
        //NUMBER VALUE
        if (isset($request->keyword)) {
            $listId = $this->getListIdItems($request);
        }
        //create new class model object
        $invetoryPaging =  ProductModel::where('update_kiotviet', '!=', 'outofdate')
            ->where('status', 1);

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
        $invetory_list =  ProductModel::where('update_kiotviet', '!=', 'outofdate')
            ->where('status', 1);

        //group filter
        if ($request->groups) {
            foreach ($request->groups as $label => $group)
                $invetory_list = $invetory_list->where($this->groupcolumnArray[$label], $group);
        }

        $invetory_list = $invetory_list->select(
            'id',
            'title',
            DB::raw("CONCAT(code_kiotviet, ' ', title) as search_field")
        )->get();

        return $this->searchListId($request->keyword, $invetory_list, "search_field");
    }

    protected function searchListId($keyword, $listItems, $range)
    {
        $listId = array();
        $listWeight = array();
        $baseWeight = 1000;
        if ($keyword) {
            //calculate weight
            $keyword_adjust = strtolower($this->buildSearchString($keyword));
            $keyword_adjust = str_replace("|", "\|", $keyword_adjust);
        }
        if (count($listItems) > 0) {
            foreach ($listItems as $item) {
                if (!$keyword) {
                    $weight = $baseWeight * 1000;
                } else {
                    $range_adjust = strtolower($this->buildSearchString($item->$range));
                    $range_adjust = str_replace("|", "\|", $range_adjust);
                    //same
                    if ($keyword_adjust == $range_adjust) {
                        $weight = $baseWeight * 10000;
                    }
                    //absolute
                    elseif (strpos($range_adjust, $keyword_adjust) !== false) {
                        $weight = $baseWeight * 1000;
                    }
                    //relative
                    else {
                        $keyword_slices = explode(' ', trim($keyword_adjust));
                        $weight = $baseWeight;
                        foreach ($keyword_slices as $keyword_slice) {
                            if ($keyword_slice) {
                                if (strpos($range_adjust, $keyword_slice) !== false)
                                    $weight += 10;
                            }
                        }
                    }
                }

                //add valid item
                if ($weight > $baseWeight) {
                    $listId[] =  $item->id;
                    $listTitle[] =  $item->title;
                    $listWeight[] = $weight;
                }
            }

            //sort array
            uksort($listId, function ($k1, $k2) use ($listWeight, $listTitle) {
                if ($listWeight[$k1] > $listWeight[$k2]) {
                    return -1;
                } elseif ($listWeight[$k1] < $listWeight[$k2]) {
                    return 1;
                }
                setlocale(LC_COLLATE, 'vi_VN.UTF-8');
                return strcoll($listTitle[$k1], $listTitle[$k2]);
            });

            $listId = array_values($listId);
            //return
        }
        return  $listId;
    }
}

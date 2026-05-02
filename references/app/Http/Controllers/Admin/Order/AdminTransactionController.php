<?php

namespace App\Http\Controllers\Admin\Order;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Auth;
use Mail;


use Validator;
use App\Models\ProfileAddressModel;
use App\Models\ProductModel;
use App\Models\User;


use App\Models\OrderTransactionModel;
use App\Models\OrderTransactionDetailModel;
use App\Models\OrderTransactionStateModel;

use App\Api\GiaoHang\GiaoHangTietKiem;
use App\Contracts\Discount\GroupDiscountServiceContract;
use App\Contracts\Discount\OrderDiscountServiceContract;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Contracts\Repositories\OrderTransactionRepoContract;
use App\Http\Controllers\Admin\General\AdminContentManeger;
use App\Models\DeliveryModel;
use App\Models\ProductLv3Model;
use App\Repositories\OrderOrderRepo;
use App\Repositories\OrderTransactionRepo;
use App\Services\Discount\CartGroupDiscountService;
use App\Services\Discount\CartOrderDiscountService;
use App\Services\Ghtk\GHTKService;
use App\Services\GiaoHangNhanh\GiaoHangNhanhPriceService;
use App\Services\ViettelPost\ViettelPostgetPriceWithTextService;

class AdminTransactionController extends AdminContentManeger
{
    private ViettelPostgetPriceWithTextService $ViettelPostGetPriceWithTextService;
    private GiaoHangNhanhPriceService $ghnPriceService;
    private OrderTransactionRepoContract $orderTransactionRepo;
    private OrderDiscountServiceContract $orderDiscountService;
    private GroupDiscountServiceContract $groupdiscountservice;


    function __construct()
    {
        $this->orderTransactionRepo = new OrderTransactionRepo();
        $this->orderDiscountService = new CartOrderDiscountService();
        $this->groupdiscountservice = new CartGroupDiscountService();


        //pricewittextservicce
        $this->ghnPriceService = new GiaoHangNhanhPriceService();
        $this->ghtkService = new GHTKService();


        $this->ViettelPostGetPriceWithTextService = new ViettelPostgetPriceWithTextService();
        //object item
        $this->dataTable = 'order_transactions';
        //label table
        $this->labelSession = 'Transaction';
        //label route
        $this->labelRoute = 'transaction';
        //label model
        $this->labelModel = 'transaction';
        //images folder
        $this->imagesDir = array();
        $this->imagesDir['original'] = 'upload/images/transaction';
        $this->imagesDir['standard'] = 'upload/images/transaction/standard';
        $this->imagesDir['thumb'] = 'upload/images/transaction/thumb';

        $this->validRequest = array(
            'title' => 'required | max:512',
            'slug' => 'max:512',
            'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'no' => 'numeric|digits_between:1,11',

        );

        //search field
        $this->search_field = 'first_name';
        $this->sortColumnArray = ['state_code', 'last_name', 'created_at'];
        // groups id column
        $this->groupcolumnArray = array(
            'lv1' => 'order_transaction_states.code',
        );

        // view name space
        $this->view = array();
        $this->view['dir'] = 'transaction';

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
        $menu['name_lv1'] = 'transactions';
        $menu['name_lv2'] = 'transaction_list';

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
        $pageInfo['header'] = 'Danh sách đơn hàng';
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);

        return view('admin.pages.' . $this->view['dir'] . '.index', [
            'pageInfo' => $pageInfo,
            'listConfig' => $listConfig,
            'listItems' => $listItems,
            'paging' => $paging,
            'static' => $this->static,
        ]);
    }
    public function edit($id)
    {
        $shipMethods = DeliveryModel::get();
        $transaction = $this->orderTransactionRepo->getFullInfoTransaction($id);
        $giaoHangTietKiem = new GiaoHangTietKiem();
        $GHTKservice = new  GHTKService() ;
        $getdeclaredPriceGHTK = $GHTKservice->declaredPrice($transaction->total_amount,$giaoHangTietKiem->getDeliveryInfoAdmin($transaction)->fee->ship_fee_only );
        $deliFees = [
            // 'VTPOST' => $this->ViettelPostGetPriceWithTextService->declaredPrice($transaction->total_amount, $this->ViettelPostGetPriceWithTextService->getPriceWithText($transaction) ),
            'GHTK' => $getdeclaredPriceGHTK,
            'GHN' => $this->ghnPriceService->declaredPrice($transaction->total_amount, $this->ghnPriceService->getPriceWithText($transaction)['data']['total'])
        ];

        if (!$transaction) {
            return redirect()->route("admin." . $this->labelRoute . ".index");
        }


        $this->static['css'][] = '/assets/admin/css/modify_item.css';
        $this->static['css'][] = '/assets/front/css/main.css';
        $this->static['css'][] = '/assets/front/css/payment.css';
        $this->static['css'][] = '/assets/front/css/order.css';

        $pageInfo = array();
        $pageInfo['header'] = 'Xử lý đơn hàng';

        $imagesProductDir['product']['original'] = '/upload/images/product/';
        $imagesProductDir['product']['standard'] = '/upload/images/product/standard/';
        $imagesProductDir['product']['thumb'] = '/upload/images/product/thumb/';

        $imagesProductDir['productLv1']['original'] = '/upload/images/product_lv1/';
        $imagesProductDir['productLv1']['standard'] = '/upload/images/product_lv1/standard/';
        $imagesProductDir['productLv1']['thumb'] = '/upload/images/product_lv1/thumb/';

        $transactionItems = OrderTransactionDetailModel::where('id_transaction', $id)->get();
        $orderDiscountCmt=0;
        $groupDiscount = 0;
        foreach($transactionItems as $item){
            $orderDiscountCmt+= $item->item_discount;
            $product = ProductModel::where('id',$item->id_product)->with('productLv3')->first();
            $groupDiscount += $this->groupdiscountservice->getDiscountGroup($item->price,$product->productLv3->id_kiotviet);
        }
        $transaction->orderDiscountCmt = $orderDiscountCmt;
        $transaction->groupDiscount = $groupDiscount;

        return view('admin.pages.' . $this->view['dir'] . '.edit', [
            'pageInfo' => $pageInfo,
            'static' => $this->static,
            'shipMethods' =>  $shipMethods,
            'deliFees' => $deliFees,
            'transaction' => $transaction,
            'imagesProductDir' => $imagesProductDir

        ]);
    }

    public function modifyItem(request $request)
    {

        $transactionId = $request->transactionId;

        $productId = $request->productId;
        if ($request->qty > 0)
            $qty = $request->qty;
        else
            $qty = 1;

        if ($request->qty > 0)
            $price = $request->price;


        $item = ProductModel::select('*')
            ->where('id', $productId)
            ->first();

        if (!$item) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không đúng id";
            return response()->json($responseData);
        }

        $transactionItem = OrderTransactionDetailModel::where('id_transaction', $transactionId)
            ->where('id_product', $productId)
            ->first();

        if (!$transactionItem) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không có trong giỏ";
            return response()->json($responseData);
        } else {
            $transactionItem->qty = $qty;
            $transactionItem->price = $price;
        }
        $transactionItem->save();
        $transactionItems = OrderTransactionDetailModel::where('id_transaction', $transactionId)->get();
        $orderDiscountCmt=0;
        $groupDiscount = 0;
        foreach($transactionItems as $item){
            $orderDiscountCmt+= $item->item_discount;
            $product = ProductModel::where('id',$item->id_product)->with('productLv3')->first();
            $groupDiscount += $this->groupdiscountservice->getDiscountGroup($item->price,$product->productLv3->id_kiotviet);
        }

        $GHTKservice = new  GHTKService() ;
        $transaction = $this->orderTransactionRepo->getFullInfoTransaction($transactionId);

        //update transaction
        $updateTransaction = OrderTransactionModel::where('id', $transactionId)->first();
        $updateTransaction->total_amount = $transaction->totalAmount;
        $updateTransaction->total_weight = $transaction->totalWeight;

        if ($transaction->delivery_unit_code == 'VTPOST') {
            $updateTransaction->ship_cost = $this->ViettelPostGetPriceWithTextService->declaredPrice($transaction->total_amount, $this->ViettelPostGetPriceWithTextService->getPriceWithText($transaction));
        } elseif ($transaction->delivery_unit_code == 'GHTK') {
            $giaoHangTietKiem = new GiaoHangTietKiem();
            $updateTransaction->ship_cost =  $GHTKservice->declaredPrice($transaction->total_amount,$giaoHangTietKiem->getDeliveryInfoAdmin($transaction)->fee->ship_fee_only );
        } elseif ($transaction->delivery_unit_code == 'GHN') {
            $updateTransaction->ship_cost = $this->ghnPriceService->declaredPrice($transaction->total_amount, $this->ghnPriceService->getPriceWithText($transaction)['data']['total']);
        }
        $updateTransaction->order_discount = $this->orderDiscountService->getDiscountOrder($updateTransaction->total_amount - $orderDiscountCmt);
        $updateTransaction->save();
        foreach ($transaction->order->details as $product) {
            if ($product->info->id == $productId) {
                $responseData['modifyItem'] = $product;
            }
        }
        $responseData['state'] = "success";
        $responseData['transaction'] = $transaction;
        $responseData['orderDiscountCmt'] = $orderDiscountCmt;
        $responseData['orderDiscount'] = $updateTransaction->order_discount;
        $responseData['groupDiscount'] = $groupDiscount;


        $transaction = $this->orderTransactionRepo->getFullInfoTransaction($transactionId);
        $giaoHangTietKiem = new GiaoHangTietKiem();
        $GHTKservice = new  GHTKService() ;
        $getdeclaredPriceGHTK = $GHTKservice->declaredPrice($transaction->total_amount,$giaoHangTietKiem->getDeliveryInfoAdmin($transaction)->fee->ship_fee_only );
        $deliFees = [
            // 'VTPOST' => $this->ViettelPostGetPriceWithTextService->declaredPrice($transaction->total_amount, $this->ViettelPostGetPriceWithTextService->getPriceWithText($transaction) ),
            'GHTK' => $getdeclaredPriceGHTK,
            'GHN' => $this->ghnPriceService->declaredPrice($transaction->total_amount, $this->ghnPriceService->getPriceWithText($transaction)['data']['total'])
        ];
        $transaction = OrderTransactionModel::where('id', $transactionId)->first();
        $transaction->ship_cost = $deliFees[$request->selectedShipMethod];
        if(($this->orderDiscountService->getDiscountOrder($transaction->total_amount - $orderDiscountCmt) != 0)){
            $transaction->order_discount = $this->orderDiscountService->getDiscountOrder($transaction->total_amount - $orderDiscountCmt);
        }else{
            $transaction->order_discount = 0;
        }
        $transaction->save();
        $transaction->orderDiscountCmt = $orderDiscountCmt;
        $responseData['shipFees'] = $deliFees;
        $responseData['selectedShipCost'] = $deliFees[$request->selectedShipMethod];
        return response()->json($responseData);
    }

    public function deleteItem(request $request)
    {
        $transactionId = $request->transactionId;
        $productId = $request->productId;
        $item = ProductModel::select('*')
            ->where('id', $productId)
            ->first();

        if (!$item) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không đúng id";
            return response()->json($responseData);
        }

        $transactionItem = OrderTransactionDetailModel::where('id_transaction', $transactionId)
            ->where('id_product', $productId)
            ->delete();

        if (!$transactionItem) {
            $responseData['state'] = "error";
            $responseData['message'] = "sản phẩm không có trong giỏ";
            return response()->json($responseData);
        }
        $transactionItems = OrderTransactionDetailModel::where('id_transaction', $transactionId)->get();
        $orderDiscountCmt=0;
        $groupDiscount = 0;
        foreach($transactionItems as $item){
            $orderDiscountCmt+= $item->item_discount;
            $product = ProductModel::where('id',$item->id_product)->with('productLv3')->first();
            $groupDiscount += $this->groupdiscountservice->getDiscountGroup($item->price,$product->productLv3->id_kiotviet);
        }

        $transaction = $this->orderTransactionRepo->getFullInfoTransaction($transactionId);
        //update transaction
        $updateTransaction = OrderTransactionModel::where('id', $transactionId)->first();
        $updateTransaction->total_amount = $transaction->totalAmount;
        $updateTransaction->total_weight = $transaction->totalWeight;
        if ($transaction->delivery_unit_code == 'VTPOST') {
            $updateTransaction->ship_cost = $this->ViettelPostGetPriceWithTextService->getPriceWithText($transaction);
        } elseif ($transaction->delivery_unit_code == 'GHTK') {
            $giaoHangTietKiem = new GiaoHangTietKiem();
            $updateTransaction->ship_cost = $giaoHangTietKiem->getDeliveryInfoAdmin($transaction)->fee->ship_fee_only;
        }
        $updateTransaction->order_discount = $this->orderDiscountService->getDiscountOrder($updateTransaction->total_amount - $orderDiscountCmt);
        $updateTransaction->save();
        $transaction->ship_cost = $updateTransaction->ship_cost;

        foreach ($transaction->order->details as $product) {
            if ($product->info->id == $productId) {
                $responseData['modifyItem'] = $product;
            }
        }
        $responseData['state'] = "success";
        $responseData['transaction'] = $transaction;
        $responseData['removedItem']['id'] = $productId;
        $responseData['orderDiscountCmt'] = $orderDiscountCmt;
        $responseData['groupDiscount'] = $groupDiscount;
        $responseData['orderDiscount'] = $updateTransaction->order_discount;

        $transaction = $this->orderTransactionRepo->getFullInfoTransaction($transactionId);
        $giaoHangTietKiem = new GiaoHangTietKiem();
        $GHTKservice = new  GHTKService() ;
        $getdeclaredPriceGHTK = $GHTKservice->declaredPrice($transaction->total_amount,$giaoHangTietKiem->getDeliveryInfoAdmin($transaction)->fee->ship_fee_only );
        $deliFees = [
            // 'VTPOST' => $this->ViettelPostGetPriceWithTextService->declaredPrice($transaction->total_amount, $this->ViettelPostGetPriceWithTextService->getPriceWithText($transaction) ),
            'GHTK' => $getdeclaredPriceGHTK,
            'GHN' => $this->ghnPriceService->declaredPrice($transaction->total_amount, $this->ghnPriceService->getPriceWithText($transaction)['data']['total'])
        ];
        $transaction = OrderTransactionModel::where('id', $transactionId)->first();
        $transaction->ship_cost = $deliFees[$request->selectedShipMethod];
        $transaction->order_discount = $this->orderDiscountService->getDiscountOrder($transaction->total_amount - $orderDiscountCmt);
        $transaction->save();
        $responseData['shipFees'] = $deliFees;
        $responseData['selectedShipCost'] = $deliFees[$request->selectedShipMethod];
        $responseData['shipFees'] = $deliFees;
        return response()->json($responseData);
    }

    public function changeDeliveryMethod(request $request)
    {
        $transactionId = $request->transactionId;
        $transaction = OrderTransactionModel::where('id', $transactionId)->first();
        $transaction->delivery_unit_code = $request->deliveryMethod;
        $transaction->ship_cost = $request->deliveryFee;
        $transaction->save();
        $responseData['state'] = "success";
        return response()->json($responseData);
    }

    public function verifyTransaction(request $request)
    {
        $transactionId = $request->transactionId;
        //state
        $transactionState = new OrderTransactionStateModel();
        $transactionState->id_transaction = $transactionId;
        $transactionState->id_user = Auth::id();
        $transactionState->code = 2;
        $transactionState->name = "Đã xác nhận";
        $transactionState->save();


        //send order to kiotViet

        $transaction = OrderTransactionModel::where('id', $transactionId)->first();
        $transactionDetails = OrderTransactionDetailModel::where('id_transaction', $transaction->id)->get();
        $orderDiscountCmt=0;
        $groupDiscount = 0;
        foreach($transactionDetails as $item){
            $orderDiscountCmt+= $item->item_discount;
            $product = ProductModel::where('id',$item->id_product)->with('productLv3')->first();
            $groupDiscount += $this->groupdiscountservice->getDiscountGroup($item->price,$product->productLv3->id_kiotviet);
        }
        $totalDiscount = $transaction->order_discount + $orderDiscountCmt + $groupDiscount;
        $transaction->order_discount = $totalDiscount;
        $transaction->save();

        // send mail
        $user = User::where('id', $transaction->user_id)->first();
        $to_title = config('app.name') . ": Đã Xác Nhận Đơn Hàng";
        $to_mail = $user->email;
        $to_name = $user->first_name . ' ' . $user->last_name;

        $data = array('user' =>  $user, 'transaction' => $transaction, 'transactionState' => $transactionState, 'transactionDetails' => $transactionDetails);


        Mail::send('front.components.cart.mails.customer_verify_order', $data, function ($message) use ($to_mail, $to_title, $to_name) {
            $message->to($to_mail, $to_name)
                ->subject($to_title);
        });

        $permitUsers = User::unlockListuser(301);
        foreach ($permitUsers as $permitUser) {
            $mailList[] = $permitUser->email;
        }

        Mail::send('front.components.cart.mails.employee_verify_order', $data, function ($message) use ($mailList, $to_title, $to_name) {
            $message->to($mailList, $to_name)
                ->subject($to_title);
        });



        $responseData['state'] = "success";
        return response()->json($responseData);
    }

    public function cancelTransaction(request $request)
    {
        $transactionId = $request->transactionId;

        //state
        $transactionState = new OrderTransactionStateModel();
        $transactionState->id_transaction = $transactionId;
        $transactionState->id_user = Auth::id();
        $transactionState->code = 9;
        $transactionState->name = "Đã Hủy";
        $transactionState->save();

        $transaction = OrderTransactionModel::where('id', $transactionId)->first();
        $transactionDetails = OrderTransactionDetailModel::where('id_transaction', $transaction->id)->get();
        // send mail
        $user = User::where('id', $transaction->user_id)->first();
        $to_title = config('app.name') . ": Hủy Đơn Hàng";
        $to_mail = $user->email;
        $to_name = $user->first_name . ' ' . $user->last_name;

        $data = array('user' =>  $user, 'transaction' => $transaction, 'transactionState' => $transactionState, 'transactionDetails' => $transactionDetails);


        Mail::send('front.components.cart.mails.customer_cancel_order', $data, function ($message) use ($to_mail, $to_title, $to_name) {
            $message->to($to_mail, $to_name)
                ->subject($to_title);
        });

        $permitUsers = User::unlockListuser(301);
        foreach ($permitUsers as $permitUser) {
            $mailList[] = $permitUser->email;
        }

        Mail::send('front.components.cart.mails.employee_cancel_order', $data, function ($message) use ($mailList, $to_title, $to_name) {
            $message->to($mailList, $to_name)
                ->subject($to_title);
        });



        $responseData['state'] = "success";
        return response()->json($responseData);
    }

    public function getItemsListData($request)
    {
        //create new class model object
        $invetory =  DB::table($this->dataTable)
            ->select($this->dataTable . '.*', 'users.first_name', 'users.last_name', 'order_transaction_states.code as state_code', 'order_transaction_states.name as state_name')
            ->join('users', 'users.id', '=', $this->dataTable . '.user_id')
            ->leftJoin('order_transaction_states', function ($query) {
                $query->on('order_transaction_states.id_transaction', '=', $this->dataTable . '.id')
                    ->whereRaw('order_transaction_states.id IN (select MAX(state.id) from order_transaction_states as state join ' . $this->dataTable . ' as transaction on state.id_transaction = transaction.id group by state.id_transaction)');
            });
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
            $invetory = $invetory->orderBy('code', 'desc');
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

    protected function getListIdItems($request)
    {
        //search
        $invetory =  DB::table($this->dataTable)
            ->select($this->dataTable . '.*', 'users.first_name', 'users.last_name', 'order_transaction_states.code as state_code', 'order_transaction_states.name as state_name')
            ->join('users', 'users.id', '=', $this->dataTable . '.user_id')
            ->leftJoin('order_transaction_states', function ($query) {
                $query->on('order_transaction_states.id_transaction', '=', $this->dataTable . '.id')
                    ->whereRaw('order_transaction_states.id IN (select MAX(state.id) from order_transaction_states as state join ' . $this->dataTable . ' as transaction on state.id_transaction = transaction.id group by state.id_transaction)');
            });


        //group filter
        if ($request->groups) {
            foreach ($request->groups as $label => $group)
                $invetory = $invetory->where($this->groupcolumnArray[$label], $group);
        }

        $invetory = $invetory->get();

        $listId = $this->searchListId($request->keyword, $invetory, $request->search_field);
        return $listId;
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

                $range = $item->last_name . " " . $item->first_name;

                if (!$keyword) {
                    $weight = $baseWeight * 1000;
                } else {
                    $range_adjust = strtolower($this->buildSearchString($range));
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
                    $listWeight[] = $weight;
                }
            }

            //sort array
            uksort($listId, function ($k1, $k2) use ($listWeight) {
                if ($listWeight[$k2] > $listWeight[$k1])
                    return true;
                return false;
            });

            $listId = array_values($listId);
            //return
        }
        return  $listId;
    }

    public function getPagingConfig($request)
    {
        //NUMBER VALUE
        if (isset($request->keyword)) {
            $listId = $this->getListIdItems($request);
        }
        //create new class model object
        $invetoryPaging =   DB::table($this->dataTable)
            ->select($this->dataTable . '.*', 'users.first_name', 'users.last_name', 'order_transaction_states.code as state_code', 'order_transaction_states.name as state_name')
            ->leftJoin('users', 'users.id', '=', $this->dataTable . '.user_id')
            ->leftJoin('order_transaction_states', function ($query) {
                $query->on('order_transaction_states.id_transaction', '=', $this->dataTable . '.id')
                    ->whereRaw('order_transaction_states.id IN (select MAX(state.id) from order_transaction_states as state join ' . $this->dataTable . ' as transaction on state.id_transaction = transaction.id group by state.id_transaction)');
            });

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
}

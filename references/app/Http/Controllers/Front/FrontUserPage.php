<?php

namespace App\Http\Controllers\Front;

use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Contracts\Repositories\OrderTransactionRepoContract;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

use App\Models\OrderTransactionModel;
use App\Models\FavoriteModel;

use App\Models\ProfileAddressModel;
use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\AddressBlockModel;

use App\Models\MetaPageModel;



use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;
use App\Repositories\OrderTransactionRepo;

class FrontUserPage extends FrontContentManeger
{
    private OrderOrderRepoContract $orderOrderRepo;
    private OrderTransactionRepoContract $orderTransactionRepo;
    function __construct(){
        $this->orderOrderRepo = new OrderOrderRepo();
        $this->orderTransactionRepo = new OrderTransactionRepo();
        parent::__construct();


    }
    public function userDeskBoard(Request $request){
        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData)
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        else
            $metaHead = null;

        $breadcrumb = array(
            ['title' => 'Hô sơ'],
            ['title' => 'Trang cá nhân']
        );

        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());
        $user = Auth::user();

        $menuColumn = new \stdClass();
        $menuColumn->title = "Danh mục hồ sơ";
        $menuColumn->actived_link = route('front.user.deskboard',['email'=>$user->email]);

        return view('front.pages.profile_user',[
            'metaHead' => $metaHead,
            'static' => $this->static,
            'breadcrumb' => $breadcrumb,
            'cart' => $cart,

            'menuColumn' => $menuColumn,
            'user' => $user,
        ]);
    }

    public function userOrders(Request $request){

        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData)
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        else
            $metaHead = null;

        $breadcrumb = array(
            ['title' => 'Hô sơ'],
            ['title' => 'Trang cá nhân']
        );

        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());
        $user = Auth::user();

        $menuColumn = new \stdClass();
        $menuColumn->title = "Danh mục hồ sơ";
        $menuColumn->actived_link = route('front.user.orders',['email'=>$user->email]);

        $transactions = $this->orderTransactionRepo->getFullInFoTransactions($user->id);
        return view('front.pages.profile_order',[
            'metaHead' => $metaHead,
            'static' => $this->static,
            'breadcrumb' => $breadcrumb,
            'cart' => $cart,

            'menuColumn' => $menuColumn,
            'user' => $user,
            'transactions' => $transactions,
        ]);
    }
    public function userFavorites(Request $request){
        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData)
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        else
            $metaHead = null;

        $breadcrumb = array(
            ['title' => 'Hô sơ'],
            ['title' => 'Sản phẩm yêu thích']
        );

        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());

        $user = Auth::user();

        $menuColumn = new \stdClass();
        $menuColumn->title = "Danh mục hồ sơ";
        $menuColumn->actived_link = route('front.user.favorites',['email'=>$user->email]);

        $favoriteItems = FavoriteModel::getFullInfoFavorites($user->id);
        $favorites = FavoriteModel::getFavorites(Auth::id());


        return view('front.pages.profile_favorite',[
            'metaHead' => $metaHead,
            'static' => $this->static,
            'breadcrumb' => $breadcrumb,
            'cart' => $cart,

            'menuColumn' => $menuColumn,
            'user' => $user,
            'favoriteItems' => $favoriteItems,
            'favorites' => $favorites,
        ]);
    }
    public function userAddresses(Request $request){
        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData)
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        else
            $metaHead = null;

        $breadcrumb = array(
            ['title' => 'Hô sơ'],
            ['title' => 'Sổ địa chỉ nhận hàng']
        );

        $user = Auth::user();

        $menuColumn = new \stdClass();
        $menuColumn->title = "Sổ địa chỉ";
        $menuColumn->actived_link = route('front.user.addresses',['email'=>$user->email]);

        $cart = $this->orderOrderRepo->getFullInfoCart(Auth::id());

        $addressBook = ProfileAddressModel::getAddressBook(Auth::id());

        $cities = json_encode(AddressCityModel::select("id","name")->orderBy('no',"desc")->orderBy('name',"asc")->get());
        $dictricts = json_encode(AddressDictrictModel::select("id","name","id_city")->orderBy('name',"asc")->get());
        $blocks = json_encode(AddressBlockModel::select("id","name","id_dictrict")->orderBy('name',"asc")->get());
        $cities = str_replace("'","\'",$cities);
        $dictricts = str_replace("'","\'",$dictricts);
        $blocks = str_replace("'","\'",$blocks);

        return view('front.pages.profile_address',[
            'metaHead' => $metaHead,
            'static' => $this->static,
            'breadcrumb' => $breadcrumb,
            'menuColumn' => $menuColumn,
            'user' => $user,

            'cart' => $cart,
            'addressBook' => $addressBook,
            'cities' => $cities,
            'dictricts' => $dictricts,
            'blocks' => $blocks,
        ]);
    }

}

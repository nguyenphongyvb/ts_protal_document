<?php

namespace App\Http\Controllers\Front;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

use App\Models\MetaPageModel;

use App\Contracts\Repositories\ProductRepoContract;
use App\Repositories\ProductRepo;

use App\Contracts\Product\ProductDetailServiceContract;
use App\Contracts\Repositories\OrderOrderRepoContract;
use App\Services\Product\ProductDetailService;

use App\Models\FavoriteModel;

use App\Plugins\Paging;

use App\Http\Controllers\Front\General\FrontContentManeger;
use App\Repositories\OrderOrderRepo;
use stdClass;

class FrontSearchPage extends FrontContentManeger
{
    private ProductRepoContract $productRepo;
    private ProductDetailServiceContract $productDetailService;
    private OrderOrderRepoContract $orderOrderRepo;

    private int $numberItems;
    private int $blockPages;
    function __construct(){
        $this->productRepo = new ProductRepo();
        $this->productDetailService =  new ProductDetailService();
        $this->numberItems = 20;
        $this->blockPages = 5;
        $this->orderOrderRepo = new OrderOrderRepo();

        parent::__construct();

    }

    //SEARCH
    public function search(Request $request,$field){
        if(!$request->keyword){
            return redirect()->route('front.product.total');
        }

        $cart = $this->orderOrderRepo->getCart(Auth::id());
        $favorites = FavoriteModel::getFavorites(Auth::id());

        $urlPage = request()->path();
        $metaData = MetaPageModel::where('link',$urlPage)->first();
        if($metaData){
            $metaHead = $this->setMetaPage($metaData,'meta_page','thumb');
        }
        else{
            $metaHead = null;
        }

        $breadcrumb = array(
            ['title' => 'Tim kiếm: '.$request->keyword],
        );

        $search = new \stdClass;
        $search->keyword = null;
        $search->field = $field;

        //get table from code field get request
        $search->table = $this->getSearchTable($field);

        //keywords
        $request->session()->flash('keyword', $request->keyword);

        $search->keyword = $request->keyword;

        $searchInput = new \stdClass;
        $searchInput->keyword = $search->keyword;

        if($search->table == "products"){
            $searchInput->tablesList = array(
                ['name'=>'products','select'=>['id','title','description']],
            );
            $searchInput->searchAttribute = array(
                'products'=> ['priority'=>5,'indexSearch'=>['title']],
            );
            $searchInput->routeList = array(
                'products'=> ['route'=>'front.product.detail','parameters'=>['slug'=>'slug']],
            );
            $searchInput->weightList = array(
                'title' => 1,
            );
        }elseif($search->table == "posts"){
            $searchInput->tablesList = array(
                ['name'=>'posts','select'=>['id','title','description','image','slug', 'created_at']],
            );
            $searchInput->searchAttribute = array(
                'posts'=> ['priority'=>5,'indexSearch'=>['title']],
            );
            $searchInput->routeList = array(
                'posts'=> ['route'=>'front.article.detail','parameters'=>['slug'=>'slug']],
            );
            $searchInput->weightList = array(
                'title' => 1,
            );
        }

        $items = $this->getIDSearchResults($searchInput);

        $totalItems = count($items);
        $maxPage = ceil($totalItems/$this->numberItems);

        if(!isset($request->page))
            $activePage = 1;
        elseif($request->page <= 1)
            return redirect()->route('front.search.product',['field' => $field, 'keyword' => $search->keyword]);
        elseif($request->page > $maxPage)
            return redirect()->route('front.search.product',['field' => $field, 'keyword' => $search->keyword, 'page' => $maxPage]);
        else
            $activePage = $request->page;
        $startItem = ($activePage - 1) * $this->numberItems;
        $length = $this->numberItems;

        $itemsBlock = array_slice($items, $startItem, $length);
        $itemsIdBlock = [];
        $itemsWeight = [];
        foreach($itemsBlock as $itemBlock){
            $itemsIdBlock[] = $itemBlock->id;
            $itemsWeight[$itemBlock->id] = $itemBlock->weight;
        }
        $pages = new Paging(url()->current(), $totalItems, $this->numberItems, $activePage, $this->blockPages);
        $pages->addParameter(['key' => 'keyword', 'value' => $search->keyword]);
        $paging = $pages->calPaging();

        if($search->table == "products"){
            $isWholesaler = false;
            if(Auth::check() && Auth::user()->unlock(103)){
                $isWholesaler = true;
            }
            $items = $this->productDetailService->getSearchPageProduct($itemsIdBlock, $isWholesaler)->keyBy('id');
            // dd($items);
            $items =$items->all();
            uasort($items, function($item1, $item2) use ($itemsWeight){
                return $itemsWeight[$item1->id] < $itemsWeight[$item2->id];
            });

            $imagesProductDir['product']['original'] = '/upload/images/product/';
            $imagesProductDir['product']['standard'] = '/upload/images/product/standard/';
            $imagesProductDir['product']['thumb'] = '/upload/images/product/thumb/';
            return view('front.pages.search_total',[
                'metaHead' => $metaHead,
                'static' => $this->static,

                'cart' => $cart,
                'favorites' => $favorites,

                'breadcrumb' => $breadcrumb,

                'imagesProductDir'=> $imagesProductDir,

                'products' =>$items,
                'paging' => $paging,
                'title'=>$request->keyword
            ]);
        }elseif($search->table == "posts"){

            $items =DB::table($searchInput->tablesList[0]['name'])->select($searchInput->tablesList[0]['select'])
                        ->whereIn('id',$itemsIdBlock)
                        ->get();
            $items =$items->all();
            uasort($items, function($item1, $item2) use ($itemsWeight){
                return $itemsWeight[$item1->id] < $itemsWeight[$item2->id];
            });
            $imagesDir['post']['original'] = '/upload/images/post/';
            $imagesDir['post']['standard'] = '/upload/images/post/standard/';
            $imagesDir['post']['thumb'] = '/upload/images/post/thumb/';

            $searchField = 'tin-tuc';

            $articles = new \stdClass();
            $articles->content = $items;
            $articles->route = 'front.article.detail';

            return view('front.pages.search_total',[
                'metaHead' => $metaHead,
                'static' => $this->static,

                'cart' => $cart,
                'favorites' => $favorites,

                'breadcrumb' => $breadcrumb,

                'imagesDir'=> $imagesDir,

                'articles' =>$articles,
                'paging' => $paging,
                'searchField' => $searchField,
                'title'=>$request->keyword
            ]);
        }
    }

    protected function getSearchTable($field){
        if($field == "san-pham"){
            $table = "products";
        }elseif($field == "tin-tuc"){
            $table = "posts";
        }
        return $table;
    }

    protected function getSearchFieldList($activeField,$keyword){
        $fieldsList = array();

        $fieldsList[] = array(
            'label' => 'Sản Phẩm',
            'field' => 'products',
            'active' => 'none',
            'order' => '1',
        );

        foreach ($fieldsList as $k =>$field){
            if($field['field'] == $activeField){
                $fieldsList[$k]['active'] = 'actived';
            }
            $fieldsList[$k]['link'] = route('default.search',['field'=>$field['field']])."?keyword=".$keyword;
        }

        return json_decode(json_encode($fieldsList),false);
    }

    protected function getIDSearchResults($searchInput){
        $output = new \stdClass;
        $keyword = $this->buildSearchString($searchInput->keyword);
        $keywordArray = explode(" ",$keyword);

        $tablesList = $searchInput->tablesList;
        $searchAttribute = $searchInput->searchAttribute;
        $weightList = $searchInput->weightList;

        $output->results = array();
        foreach($tablesList as $table){
            $name = $table['name'];

            $startWeight =  $searchAttribute[$name]['priority'];

            $indexSearch = $searchAttribute[$name]['indexSearch'];

            if($table['name'] != 'products'){
                $items =DB::table($table['name'])->select($table['select'])
                                                 ->where('status',1)
                                                 ->get();
            }
            else{
                $items = $this->productRepo->getNumberActivedMasterProductForCheckSeacrch($table['select']);
            }

            $indexFields = array();
            foreach($indexSearch as $field){
                if(array_key_exists ($field,$weightList)){
                    $indexFields[] = $field;
                }
            }

            if(count($items)>0){
                foreach($items as $item){
                    $weight["start"] = $startWeight;
                    $weight["exact"] = 0;
                    $weight["approximate"] = 0;
                    $weight["total"] = 0;
                    $state = 'not_match';
                    foreach($indexFields as $field){
                        $targetField = $this->buildSearchString($item->$field);
                        //exact word
                        if(strpos($targetField, $keyword) !== false){
                            $weight["exact"] += $weightList[$field];
                            $state = 'matched';
                        }
                        //break word
                        if($state == 'not_match'){
                            if(count($keywordArray)>1){ //mutil words
                                foreach($keywordArray as $keywordElement){
                                    if(strpos($targetField, $keywordElement) !== false){
                                        $weight["approximate"] += $weightList[$field];
                                        $state = 'matched';
                                    }
                                }
                            }
                        }

                    }

                    //get information
                    if($state == 'matched'){
                        //calculate weight
                        $result["weight"] = $weight["start"]*10000 + $weight["exact"]*200000 + $weight["approximate"];
                        $result['id'] = $item->id;

                        $output->results[] =  $result;
                    }
                }

            }

        }
        //sort result acording weight
        usort($output->results,function($a,$b){
            if($a['weight'] != $b['weight']){
                return -($a['weight']<=>$b['weight']);
            }
            return -($a['id']<=>$b['id']);
        });

        return json_decode(json_encode($output->results),false);
    }
}

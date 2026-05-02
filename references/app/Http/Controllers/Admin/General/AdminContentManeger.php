<?php

namespace App\Http\Controllers\Admin\General;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminContentManeger extends Tools
{
    public function getItemsListData($request){
        //create new class model object
        $invetory =  DB::table($this->dataTable);
        //group filter
        if($request->groups){
            foreach($request->groups as $label => $group)
                $invetory = $invetory->where($this->groupcolumnArray[$label],$group);
        }

        //search
        if($request->keyword){
            $listId = $this->getListIdItems($request);
            $startPoint = ($request->active_page-1)*$request->limit;

            $listId = array_slice($listId,$startPoint,$request->limit);

            $invetory = $invetory->whereIn('id',$listId);
        }
        else{
            //skip items of previous pages
            $skipNumber = ($request->active_page-1)*$request->limit;
            $invetory = $invetory->skip($skipNumber);

            //limit item onpage
            $invetory = $invetory->limit($request->limit);
        }

        //ordering priority of items
        if($request->sorts){
            foreach($request->sorts as $column => $sort)
                if($sort){
                    $invetory = $invetory->orderBy($column,$sort);
                }
        }
        if(!$request->keyword){
            $invetory = $invetory->orderBy("created_at","desc");
        }


        //get object data of items
        $invetory = $invetory->get();
        $invetory = json_decode(json_encode($invetory),true);
        //sort result
        if( isset($listId) ){
            uasort($invetory,function($a1,$a2) use ($listId) {
                $check1 = (int) array_search($a1['id'],$listId);
                $check2 = (int) array_search($a2['id'],$listId);

                if($check2 > $check1)
                    return false;
                return true;
            });
        }

        $invetory = (array) json_decode(json_encode($invetory),false);
        return $invetory ;
    }
    public function getPagingConfig($request){
        //NUMBER VALUE
        if(isset($request->keyword)){
            $listId = $this->getListIdItems($request);
        }
        //create new class model object
        $invetoryPaging =  DB::table($this->dataTable);

        //groups filter
        if($request->groups){
            foreach($request->groups as $label => $group)
                $invetoryPaging = $invetoryPaging->where($this->groupcolumnArray[$label],$group);
        }

        //search
        if( isset($listId) ){
            $invetoryPaging = $invetoryPaging->whereIn('id',$listId);
        }

        $totalItems = $invetoryPaging->count();
        $itemsperPage = $request->limit;
        $pagesperBlock = '5';
        $activePage = $request->active_page;

        $paging = $this->configPaging($totalItems,$itemsperPage,$activePage,$pagesperBlock);
        return $paging;
    }
    protected function getListIdItems($request){
        //search
        $invetory_list =  DB::table($this->dataTable);

        //group filter
        if($request->groups){
            foreach($request->groups as $label => $group)
                $invetory_list = $invetory_list->where($this->groupcolumnArray[$label],$group);
        }

        $invetory_list = $invetory_list->select('id',$request->search_field)->get();

        $listId = $this->searchListId($request->keyword,$invetory_list,$request->search_field);
        return $listId;
    }
    protected function configPaging($totalItems,$itemsperPage,$activePage,$pagesperBlock = '5'){
        $paging = new \stdClass;
        $paging->totalPages = (int) ceil($totalItems/$itemsperPage);
        if($paging->totalPages<1)
            $paging->totalPages = 1;
        $paging->activePage = $activePage;
        $paging->pagesperBlock = $pagesperBlock;
        $radiusPages = (int) floor($paging->pagesperBlock/2);

        //exist paging when total items > block Items
        if ($paging->totalPages > $paging->pagesperBlock) {
            if ($paging->activePage <= $radiusPages) {
                //under radius, show fist items
                $paging->minPage = 1;
                $paging->maxPage = $paging->minPage + $paging->pagesperBlock - 1;

            } else if ($paging->totalPages - $paging->activePage < $radiusPages ) {

                //over raidius, shows last items
                $paging->minPage = $paging->totalPages - $paging->pagesperBlock + 1;
                $paging->maxPage = $paging->minPage + $paging->pagesperBlock - 1;
            } else {
                //normal case
                $paging->minPage = $paging->activePage - $radiusPages;
                $paging->maxPage = $paging->minPage + $paging->pagesperBlock - 1;
            }
        } else {
            //total page < block number page
            $paging->minPage = 1;
            $paging->maxPage = $paging->totalPages;
        }

        if($paging->activePage > 1){
            $paging->previousPage = $paging->activePage-1;
        }
        else{
            $paging->previousPage = 1;
        }
        if($paging->activePage < $paging->totalPages){
            $paging->nextPage = $paging->activePage + 1;
        }
        else{
            $paging->nextPage = $paging->totalPages;
        }

        return $paging;
    }
    protected function searchList($keyword, $listItems, $range){
        $resultItems = array();
        $listWeight = array();
        $baseWeight = 1000;
        if($keyword){
            //calculate weight
            $keyword_adjust = $this->stripMark($keyword);
            // $keyword_adjust = str_replace("|","\|",$keyword_adjust);
        }

        if(count($listItems)>0){
            foreach($listItems as $item){

                if(!$keyword){
                    $weight = $baseWeight*1000;
                }
                else{

                    $range_adjust = $this->stripMark($item->$range);
                    // $range_adjust = str_replace("|","\|",$range_adjust);

                    //same
                    if($keyword_adjust == $range_adjust){
                        $weight = $baseWeight*10000;
                    }

                    //absolute
                    elseif(strpos($range_adjust,$keyword_adjust)!==false){
                        $weight = $baseWeight*1000;
                    }

                    //relative
                    else{
                        $keyword_slices = explode(' ', trim($keyword_adjust));
                        $weight = $baseWeight;
                        foreach($keyword_slices as $keyword_slice){
                            if($keyword_slice){
                                if(strpos($range_adjust,$keyword_slice)!==false)
                                    $weight += 10;
                            }
                        }
                    }
                }

                //add valid item
                if($weight >$baseWeight){
                    $resultItems[] =$item;
                    $listWeight[] = $weight;
                }

            }
            //sort array
            uksort($resultItems, function($k1,$k2) use ($listWeight) {
                if($listWeight[$k2]> $listWeight[$k1])
                    return true;
                return false;
            });

            $resultItems = array_values($resultItems);
            //return
            return  $resultItems;
        }
    }
    protected function searchListId($keyword, $listItems, $range){
        $listId = array();
        $listWeight = array();
        $baseWeight = 1000;
        if($keyword){
            //calculate weight
            $keyword_adjust = strtolower($this->buildSearchString($keyword));
            $keyword_adjust = str_replace("|","\|",$keyword_adjust);
        }
        if(count($listItems)>0){
            foreach($listItems as $item){
                if(!$keyword){
                    $weight = $baseWeight*1000;
                }
                else{
                    $range_adjust = strtolower($this->buildSearchString($item->$range));
                    $range_adjust = str_replace("|","\|",$range_adjust);
                    //same
                    if($keyword_adjust == $range_adjust){
                        $weight = $baseWeight*10000;
                    }
                    //absolute
                    elseif(strpos($range_adjust,$keyword_adjust)!==false){
                        $weight = $baseWeight*1000;
                    }
                    //relative
                    else{
                        $keyword_slices = explode(' ', trim($keyword_adjust));
                        $weight = $baseWeight;
                        foreach($keyword_slices as $keyword_slice){
                            if($keyword_slice){
                                if(strpos($range_adjust,$keyword_slice)!==false)
                                    $weight += 10;
                            }
                        }
                    }
                }

                //add valid item
                if($weight >$baseWeight){
                    $listId[]=  $item->id;
                    $listWeight[] = $weight;
                }

            }

            //sort array
            uksort($listId, function($k1,$k2) use ($listWeight) {
                if($listWeight[$k2]> $listWeight[$k1])
                    return true;
                return false;
            });

            $listId = array_values($listId);
            //return
        }
        return  $listId;
    }

    protected function setItemsInput($request){
        $listConfig = new \stdClass;
        $listConfig->search_field = $this->search_field;
        if($request->session()->has($this->labelSession.'ListItems.limit'))
            $listConfig->limit = $request->session()->get($this->labelSession.'ListItems.limit');
        else
            $listConfig->limit = 10;

        if($request->session()->has($this->labelSession.'ListItems.active_page'))
            $listConfig->active_page = $request->session()->get($this->labelSession.'ListItems.active_page');
        else
            $listConfig->active_page = 1;

        if($request->session()->has($this->labelSession.'ListItems.keyword'))
            $listConfig->keyword = $request->session()->get($this->labelSession.'ListItems.keyword');
        else
            $listConfig->keyword = null;

        if($request->session()->has($this->labelSession.'ListItems.group'))
            $listConfig->groups = $request->session()->get($this->labelSession.'ListItems.group');
        else
            $listConfig->groups = null;

        if($request->session()->has($this->labelSession.'ListItems.sort'))
            $listConfig->sorts = $request->session()->get($this->labelSession.'ListItems.sort');
        else
            $listConfig->sorts = null;
        return $listConfig;
    }
    protected function checkAndGetPagingConfig($listConfig){
        $paging = $this->getPagingConfig($listConfig);

        //set active page when ecceed min and max bounds
        if($paging->activePage > $paging->maxPage){
            $listConfig->active_page = $paging->maxPage;
            $paging = $this->getPagingConfig($listConfig);
        }
        if($paging->activePage < $paging->minPage){
            $listConfig->active_page = $paging->minPage;
            $paging = $this->getPagingConfig($listConfig);
        }

        return  $paging;
    }
    protected function ajaxItemsDataArray($request){
        //seting request of data
        $listConfig = new \stdClass;
        $listConfig = $this->setItemsInput($request);
        $paging = $this->checkAndGetPagingConfig($listConfig);
        $listItems = $this->getItemsListData($listConfig);
        
        //response HTML
        $responseData['html'] = view('admin.components.'. $this->view['dir'].'.list_data_board',[
            'listConfig'=>$listConfig,
            'listItems'=> $listItems,
            'paging' => $paging
        ])->render();

        return $responseData;
    }

    public function filterData(Request $request){
        //reset page to 1
        $request->session()->forget($this->labelSession.'ListItems.active_page');
        //set actived page
        if(isset($request->active_page)){
            $active_page = (int) $request->active_page;
            $request->session()->put($this->labelSession.'ListItems.active_page',$active_page);
        }
        //set limit items per page
        if(isset($request->limit)){
            $limit = (int) $request->limit;
            $request->session()->put($this->labelSession.'ListItems.limit',$limit);
        }
        //set keyword
        if(isset($request->keyword_search)){
            if(isset($request->keyword)){
                $keyword = $request->keyword;
                $request->session()->put($this->labelSession.'ListItems.keyword',$keyword);
            }
            else{
                $request->session()->forget($this->labelSession.'ListItems.keyword');
            }
        }

        //set field sort data
        if(isset($request->sortColumn)){
            if(in_array($request->sortColumn,$this->sortColumnArray)){
                $request->session()->forget($this->labelSession.'ListItems.sort');
                if($request->sortValue == "asc" || $request->sortValue == "desc"){
                    $sortColumn = $request->sortColumn;
                    $sortValue = $request->sortValue;
                    $request->session()->put($this->labelSession.'ListItems.sort.'.$request->sortColumn,$sortValue);
                }
            }
        }
        // set field filter group column
        if(isset($request->groups)){
            $request->session()->forget($this->labelSession.'ListItems.group');
            $group_arr = json_decode($request->groups);
            foreach($group_arr as $label => $value){
                if($value)
                    $request->session()->put($this->labelSession.'ListItems.group.'.$label,$value);
            }

        }
        $responseData = $this->ajaxItemsDataArray($request);
        return response()->json($responseData);

    }
    public function modifyStatus(Request $request){
        if($request->id){
            $id_array = explode("-",$request->id);
            $command = $request->command;
            foreach($id_array as $id){
                $item = DB::table($this->dataTable)->where('id',$id)->first();
                $item = (array) $item;

                if($command === "on"){
                    $item['status'] = 1;
                }
                elseif($command === "off"){
                    $item['status'] = 0;
                }
                DB::table($this->dataTable)->where('id',$id)->update($item);
            }

            $responseData["status"] = "success";
        }else{
            $responseData["status"] = "no_items";
        }
        return response()->json($responseData);
    }
    public function destroyWarn(Request $request){
        $items['id_array'] = $request->id;
        $items['route'] = route('admin.'.$this->labelRoute.'.destroy.list');

        //response HTML
        $responseData['html'] = view('admin.components.layout.data_destroy_warn',[
            'items'=>$items,
        ])->render();

        return response()->json($responseData);
    }
    protected function checkAndDeleteImage($id,$column="image"){
        //kiểm tra có ảnh có sẳn không
        $check = DB::table($this->dataTable)->select($column)->where('id',$id)->first();
        //có thì xóa đi
        if(isset($check->$column)){
            $this->deleteImage($check->$column,$this->imagesDir['original']);
            $this->deleteImage($check->$column,$this->imagesDir['standard']);
            $this->deleteImage($check->$column,$this->imagesDir['thumb']);
        }
    }

}

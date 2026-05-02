<?php

namespace App\Plugins;

class Paging
{
    private $urlPage;
    private $totalItems;
    private $numberItems;
    private $activedPage;
    private $blockPages;
    private $maxPage;

    private $parameters;
    private $paraUrl;


    function __construct($urlPage, $totalItems, $numberItems, $activedPage, $blockPages=5){
        $this->urlPage = $urlPage;
        $this->totalItems = $totalItems;
        $this->numberItems = $numberItems;
        $this->activedPage = $activedPage;
        $this->blockPages = $blockPages;
        $this->maxPage = ceil($this->totalItems / $this->numberItems);

    }

    function addParameter($parameter){
        $this->parameters[$parameter['key']] = $parameter['value'];
    }

    function calPaging(){
        $this->paraUrl = $this->getParaUrl();

        $paging = new \stdClass();

        if($this->totalItems <= $this->numberItems){
            return null;
        }

        $paging->urlPage = $this->urlPage;
        //condition of actived page
        if($this->activedPage < 1){
            $this->activedPage = 1;
        }
        elseif($this->activedPage > $this->maxPage){
            $this->activedPage = $this->maxPage;
        }
        $paging->activedPage = $this->activedPage;

        //previous
        if($this->activedPage > 1){
            $paging->previousPage = $this->activedPage - 1;
            if(isset($this->parameters)){
                $paging->previousPageLink = $this->paraUrl."&page=".($this->activedPage - 1);
            }
            else{
                $paging->previousPageLink = $this->paraUrl."?page=".($this->activedPage - 1);
            }

            $paging->minPage = 1;
            if(isset($this->parameters)){
                $paging->minPageLink = $this->paraUrl."&page=1";
            }
            else{
                $paging->minPageLink = $this->paraUrl."?page=1";
            }
        }

        //continious
        if($this->activedPage < $this->maxPage){
            $paging->nextPage = $this->activedPage + 1;
            if(isset($this->parameters)){
                $paging->nextPageLink = $this->paraUrl."&page=".($this->activedPage + 1);
            }
            else{
                $paging->nextPageLink = $this->paraUrl."?page=".($this->activedPage + 1);
            }

            $paging->maxPage = $this->maxPage;
            if(isset($this->parameters)){
                $paging->maxPageLink = $this->paraUrl."&page=".($this->maxPage);
            }
            else{
                $paging->maxPageLink = $this->paraUrl."?page=".($this->maxPage);
            }
        }

        //block of showed pages
        $paging->showedPages = $this->centerActivedPage();

        return $paging;
    }
    function centerActivedPage(){
        if($this->totalItems <= $this->numberItems)
            $pages = array();

        if($this->maxPage <= $this->blockPages){
            for($page = 1; $page <= $this->maxPage; $page++){
                $pages[] = $page;
            }
        }else{
            $radius = ceil(($this->blockPages - 1) / 2);
            $radiusLeft = ceil(($this->blockPages-1)/$radius);
            $radiusRight = floor(($this->blockPages-1)/$radius);

            if($this->activedPage - $radiusLeft < 1){
                for($page = 1; $page <= $this->blockPages; $page++){
                    $pages[] = $page;
                }
            }

            elseif($this->activedPage + $radiusRight > $this->maxPage){
                for($page = $this->maxPage; $page >= ($this->maxPage - $this->blockPages +1); $page--){
                    $pages[] = $page;
                }

            }
            else{
                $lowestPage = $this->activedPage -$radiusLeft;
                $highestPage = $this->activedPage + $radiusRight;
                for($page = $lowestPage; $page <= $highestPage; $page++){
                    $pages[] = $page;
                }
            }
        }

        sort($pages);

        foreach($pages as $key => $page){
            if(isset($this->parameters)){
                $pageLinks[] = $this->paraUrl."&page=".$page;
            }
            else{
                $pageLinks[] = $this->paraUrl."?page=".$page;
            }
        }

        $showedPages = new \stdClass();
        $showedPages->pages = $pages;
        $showedPages->pageLinks = $pageLinks;

        return $showedPages;
    }

    function getParaUrl(){
        $paraUrl = $this->urlPage;

        if(isset($this->parameters)){
            $paraUrl = $paraUrl."?";

            $count = 0;
            foreach($this->parameters as $paraKey => $parameter){
                if($count === 0){
                    $paraUrl = $paraUrl.$paraKey."=".$parameter;
                }
                else{
                    $paraUrl = $paraUrl."&".$paraKey."=".$parameter;
                }

                $count++;
            }
        }

        return $paraUrl;
    }
}

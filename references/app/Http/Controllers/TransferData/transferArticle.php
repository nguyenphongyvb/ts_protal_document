<?php

namespace App\Http\Controllers\TransferData;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

use App\Models\MetaPageModel;
use App\Models\ProductLv1Model;
use App\Models\ProductLv2Model;
use App\Models\ProductLv3Model;
use App\Models\ProductModel;

use App\Models\PostLv1Model;
use App\Models\PostLv2Model;
use App\Models\PostLv3Model;
use App\Models\PostModel;

use App\Models\IntroductionModel;
use App\Models\PolicyModel;
use App\Models\RecruitmentModel;
use App\Models\SupportModel;



use App\Http\Controllers\Admin\General\AdminContentManeger;

class transferArticle extends AdminContentManeger
{
    function transferArticle(){
        $articles = DB::table('table_content')->where('type','news')->get()->toArray();
        foreach($articles as $key => $article){

            $pattern = "/src=\"(\/upload\/user\/images\/[^\"]+)\"/i";
            preg_match_all($pattern,$article->content, $matches);
            $images[$key] = $matches[1];

        }
        // print_r($images);
        foreach($images as $image){
            if(count($image) > 0 ){
                foreach($image as $path){
                    $currentFilePath = 'old'.$path;

                    $path_arr = explode("/",$path);
                    $filename = $path_arr[count($path_arr)-1];

                    $newFilePath = 'upload/images/post/details/'.$filename;

                    if(file_exists($currentFilePath) && !file_exists($newFilePath)){
                        $fileMoved = copy($currentFilePath, $newFilePath);
                        if($fileMoved){
                            echo 'moved '.$currentFilePath.' <br />';
                        }
                    }
                }
            }
        }

        foreach($articles as $key => $article){
            $article->content = str_replace("src=\"../upload/images/","src=\"/upload/images/post/details/",$article->content);
            $article->content = str_replace("src=\"/upload/user/images/hop-muc-in/","src=\"/upload/images/post/details/",$article->content);

            $article->content = str_replace("src=\"/upload/user/images/","src=\"/upload/images/post/details/",$article->content);

            $Post = new PostModel;
            $Post->id = $article->id;
            $Post->no = $article->no;
            $Post->title = $article->name;
            $Post->description = $article->description;
            $Post->content = $article->content;
            $Post->image = $article->photo;
            $Post->slug = $article->url;
            $Post->status = $article->display;
            $Post->meta_description = $article->description;
            $Post->meta_title = $article->title;
            $Post->author = $article->author;

            $Post->meta_keywords = $article->keyword;
            $Post->id_post_lv1 = ($article->id_lv1)?($article->id_lv1): 0;
            $Post->id_post_lv2 = $article->id_lv2;
            $Post->id_post_lv3 = $article->id_lv3;

            $Post->save();

        }
        print_r($articles);

    }
    function transferArticleLV2(){
        $articles = DB::table('table_content_lv2')->get()->toArray();

        foreach($articles as $key => $article){

            $Post = new PostLv2Model;
            $Post->id = $article->id;
            $Post->no = $article->no;

            $Post->title = $article->title;
            $Post->description = $article->description;
            $Post->content = $article->content;

            $Post->image = $article->photo;
            $Post->slug = $article->url;
            $Post->status = $article->display;

            $Post->meta_description = $article->description;
            $Post->meta_title = $article->title;
            $Post->meta_keywords = $article->keyword;

            $Post->id_post_lv1 = ($article->id_lv1)?($article->id_lv1): 0;

            $Post->save();

        }
        print_r($articles);

    }
    function transferArticleLV3(){
        $articles = DB::table('table_content_lv3')->get()->toArray();

        foreach($articles as $key => $article){

            $Post = new PostLv3Model;
            $Post->id = $article->id;
            $Post->no = $article->no;

            $Post->title = $article->title;
            $Post->description = $article->description;
            $Post->content = $article->content;

            $Post->image = $article->photo;
            $Post->slug = $article->url;
            $Post->status = $article->display;

            $Post->meta_description = $article->description;
            $Post->meta_title = $article->title;
            $Post->meta_keywords = $article->keyword;

            $Post->id_post_lv1 = ($article->id_lv1)?($article->id_lv1): 0;
            $Post->id_post_lv2 = $article->id_lv2;

            $Post->save();

        }
        print_r($articles);

    }
    function transferArticleLV1(){
        $articles = DB::table('table_content_lv1')->get()->toArray();

        foreach($articles as $key => $article){

            $Post = new PostLv1Model;
            $Post->id = $article->id;
            $Post->no = $article->no;

            $Post->title = $article->title;
            $Post->description = $article->description;
            $Post->content = $article->content;

            $Post->image = $article->photo;
            $Post->slug = $article->url;
            $Post->status = $article->display;

            $Post->meta_description = $article->description;
            $Post->meta_title = $article->title;
            $Post->meta_keywords = $article->keyword;

            // $Post->id_post_lv1 = ($article->id_lv1)?($article->id_lv1): 0;
            // $Post->id_post_lv2 = $article->id_lv2;
            // $Post->id_post_lv3 = $article->id_lv3;

            $Post->save();

        }
        print_r($articles);

    }
    function createThumb(){

        // $oldDir = "old/upload/content/content";
        // //images folder
        // $this->imagesDir = array();
        // $this->imagesDir['original'] = 'upload/images/post';
        // $this->imagesDir['standard'] = 'upload/images/post/standard';
        // $this->imagesDir['thumb'] = 'upload/images/post/thumb';
        // $items = PostModel::get()->toArray();

        // $oldDir = "old/upload/content/content_lv1";
        // //images folder
        // $this->imagesDir = array();
        // $this->imagesDir['original'] = 'upload/images/post_lv1';
        // $this->imagesDir['standard'] = 'upload/images/post_lv1/standard';
        // $this->imagesDir['thumb'] = 'upload/images/post_lv1/thumb';
        // $items = PostLv1Model::get()->toArray();

        // $oldDir = "old/upload/content/content_lv2";
        // //images folder
        // $this->imagesDir = array();
        // $this->imagesDir['original'] = 'upload/images/post_lv2';
        // $this->imagesDir['standard'] = 'upload/images/post_lv2/standard';
        // $this->imagesDir['thumb'] = 'upload/images/post_lv2/thumb';
        // $items = PostLv2Model::get()->toArray();

        // $oldDir = "old/upload/content/content_lv3";
        // //images folder
        // $this->imagesDir = array();
        // $this->imagesDir['original'] = 'upload/images/post_lv3';
        // $this->imagesDir['standard'] = 'upload/images/post_lv3/standard';
        // $this->imagesDir['thumb'] = 'upload/images/post_lv3/thumb';
        // $items = PostLv3Model::get()->toArray();


        $oldDir = "old/upload/content/content";

        // //images folder
        // $this->imagesDir = array();
        // $this->imagesDir['original'] = 'upload/images/introduction';
        // $this->imagesDir['standard'] = 'upload/images/introduction/standard';
        // $this->imagesDir['thumb'] = 'upload/images/introduction/thumb';
        // $items = IntroductionModel::get()->toArray();


        // //images folder
        // $this->imagesDir = array();
        // $this->imagesDir['original'] = 'upload/images/policy';
        // $this->imagesDir['standard'] = 'upload/images/policy/standard';
        // $this->imagesDir['thumb'] = 'upload/images/policy/thumb';
        // $items = PolicyModel::get()->toArray();


        // //images folder
        // $this->imagesDir = array();
        // $this->imagesDir['original'] = 'upload/images/recruitment';
        // $this->imagesDir['standard'] = 'upload/images/recruitment/standard';
        // $this->imagesDir['thumb'] = 'upload/images/recruitment/thumb';
        // $items = RecruitmentModel::get()->toArray();


        // //images folder
        // $this->imagesDir = array();
        // $this->imagesDir['original'] = 'upload/images/support';
        // $this->imagesDir['standard'] = 'upload/images/support/standard';
        // $this->imagesDir['thumb'] = 'upload/images/support/thumb';
        // $items = SupportModel::get()->toArray();




        foreach($items as $item){
            print_r($item['image']);


            $currentFilePath = $oldDir."/".$item['image'];
            $newFilePath = $this->imagesDir['original']."/".$item['image'];

            if(file_exists($currentFilePath) && !file_exists($newFilePath)){

                $fileMoved = copy($currentFilePath, $newFilePath);

                $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['standard'],500,500);
                $this->uploadThumb($item['image'],$this->imagesDir['original'],$this->imagesDir['thumb'],300,300);
                if($fileMoved){
                    echo 'moved '.$currentFilePath.' <br />';
                }
            }
        }
    }


    function transferAnotherArticle(){
        $dir="support";
        $articles = DB::table('table_content')->where('type','support')->get()->toArray();
        foreach($articles as $key => $article){

            $pattern = "/src=\"(\/upload\/user\/images\/[^\"]+)\"/i";
            preg_match_all($pattern,$article->content, $matches);
            $images[$key] = $matches[1];

        }
        // print_r($images);
        foreach($images as $image){
            if(count($image) > 0 ){
                foreach($image as $path){
                    $currentFilePath = 'old'.$path;

                    $path_arr = explode("/",$path);
                    $filename = $path_arr[count($path_arr)-1];

                    $newFilePath = 'upload/images/'.$dir.'/details/'.$filename;

                    if(file_exists($currentFilePath) && !file_exists($newFilePath)){
                        $fileMoved = copy($currentFilePath, $newFilePath);
                        if($fileMoved){
                            echo 'moved '.$currentFilePath.' <br />';
                        }
                    }
                }
            }
        }

        foreach($articles as $key => $article){
            $article->content = str_replace("src=\"../upload/images/","src=\"/upload/images/'.$dir.'/details/",$article->content);
            $article->content = str_replace("src=\"/upload/user/images/hop-muc-in/","src=\"/upload/images/'.$dir.'/details/",$article->content);

            $article->content = str_replace("src=\"/upload/user/images/","src=\"/upload/images/'.$dir.'/details/",$article->content);

            $Post = new SupportModel;
            $Post->id = $article->id;
            $Post->no = $article->no;
            $Post->title = $article->name;
            $Post->description = $article->description;
            $Post->content = $article->content;
            $Post->image = $article->photo;
            $Post->slug = $article->url;
            $Post->status = $article->display;
            $Post->meta_description = $article->description;
            $Post->meta_title = $article->title;

            $Post->meta_keywords = $article->keyword;


            $Post->save();

        }
        print_r($articles);

    }
}

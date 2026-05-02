<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

use App\Models\OptionModel;


class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    //NOMARK
        //STRING CONVERT MARK TO NO MARK
        protected function stripMark($str){
            if(!$str) return false;
            $unicode = array(
                'a'=>'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
                'A'=>'Á|À|Ả|Ã|Ạ|Ă|Ắ|Ằ|Ẳ|Ẵ|Ặ|Â|Ấ|Ầ|Ẩ|Ẫ|Ậ',
                'd'=>'đ',
                'D'=>'Đ',
                'e'=>'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
                'E'=>'É|È|Ẻ|Ẽ|Ẹ|Ê|Ế|Ề|Ể|Ễ|Ệ',
                'i'=>'í|ì|ỉ|ĩ|ị',
                'I'=>'Í|Ì|Ỉ|Ĩ|Ị',
                'o'=>'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
                'O'=>'Ó|Ò|Ỏ|Õ|Ọ|Ô|Ố|Ồ|Ổ|Ỗ|Ộ|Ơ|Ớ|Ờ|Ở|Ỡ|Ợ',
                'u'=>'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
                'U'=>'Ú|Ù|Ủ|Ũ|Ụ|Ư|Ứ|Ừ|Ử|Ữ|Ự',
                'y'=>'ý|ỳ|ỷ|ỹ|ỵ',
                'Y'=>'Ý|Ỳ|Ỷ|Ỹ|Ỵ'
            );
            foreach($unicode as $khongdau=>$codau) {
                $arr=explode("|",$codau);
                $str = str_replace($arr,$khongdau,$str);
            }

            $str = strtolower($str);
            return $str;
        }

    //STRING CONVERT MARK TO NO MARK
    protected function stripUnicode($str){
        if(!$str){
            return false;
        }

        $unicode = array(
            'a'=>'á|à|ả|ã|ạ|ă|ắ|ằ|ẳ|ẵ|ặ|â|ấ|ầ|ẩ|ẫ|ậ',
            'A'=>'Á|À|Ả|Ã|Ạ|Ă|Ắ|Ằ|Ẳ|Ẵ|Ặ|Â|Ấ|Ầ|Ẩ|Ẫ|Ậ',
            'd'=>'đ',
            'D'=>'Đ',
            'e'=>'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ',
                'E'=>'É|È|Ẻ|Ẽ|Ẹ|Ê|Ế|Ề|Ể|Ễ|Ệ',
                'i'=>'í|ì|ỉ|ĩ|ị',
                'I'=>'Í|Ì|Ỉ|Ĩ|Ị',
            'o'=>'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
                'O'=>'Ó|Ò|Ỏ|Õ|Ọ|Ô|Ố|Ồ|Ổ|Ỗ|Ộ|Ơ|Ớ|Ờ|Ở|Ỡ|Ợ',
            'u'=>'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự',
                'U'=>'Ú|Ù|Ủ|Ũ|Ụ|Ư|Ứ|Ừ|Ử|Ữ|Ự',
            'y'=>'ý|ỳ|ỷ|ỹ|ỵ',
            'Y'=>'Ý|Ỳ|Ỷ|Ỹ|Ỵ'
        );
        foreach($unicode as $khongdau=>$codau) {
            $arr=explode("|",$codau);
            $str = str_replace($arr,$khongdau,$str);
        }
        $str = str_replace('/',' ',$str);
        $str = str_replace('(',' ',$str);
        $str = preg_replace('/[^a-zA-Z0-9\-_ \/.]/','',$str);
        $str = mb_convert_case($str,MB_CASE_LOWER,'utf-8');
        $str = trim($str);
        return $str;
    }
    /**STRING CHANGE TO LINK FORM
     * Process:
     *  1. Eleminating removing mark in input string.
     *  2. Eleminating removing spaces on left and right side of string.
     *  3. Eleminating removing special symbol contained string.
     *  4. Replace (-,_, ) into (-)
    */
    protected function changelink($str) {
        $str = $this->stripUnicode($str);
        $str = preg_replace('/[^a-zA-Z0-9\-_ ]/','',$str);
        $str = preg_replace('@[-_ ]* [-_ ]*@','-',$str);
        return $str;
    }

    protected function buildSearchString($str) {
        $str = $this->stripUnicode($str);
        $str = preg_replace('/[^a-zA-Z0-9\-_ ]/','',$str);
        $str = preg_replace('@[-_ ]* [-_ ]*@',' ',$str);
        return $str;
    }

    protected function setOption($name, $value, $description = null){
        $lastModifyDateTimeCategory = OptionModel::where('name',$name)->first();
        if(!$lastModifyDateTimeCategory){
            $lastModifyDateTimeCategory = new OptionModel;
            $lastModifyDateTimeCategory->name = $name;
            $lastModifyDateTimeCategory->description = $description;

        }
        $lastModifyDateTimeCategory->value = $value;

        $lastModifyDateTimeCategory->save();
    }
    protected function getOption($name){
        $lastModifyDateTimeCategory = OptionModel::where('name',$name)->first();
        if($lastModifyDateTimeCategory)
            return $lastModifyDateTimeCategory->value;
        else
            return null;
    }
}

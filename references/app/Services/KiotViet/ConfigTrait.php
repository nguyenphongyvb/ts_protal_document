<?php

namespace App\Services\KiotViet;

use App\Models\OptionModel;

trait ConfigTrait {
    //STRING CONVERT MARK TO NO MARK
    private function setOption($name, $value, $description = null){
        $lastModifyDateTimeCategory = OptionModel::where('name',$name)->first();
        if(!$lastModifyDateTimeCategory){
            $lastModifyDateTimeCategory = new OptionModel;
            $lastModifyDateTimeCategory->name = $name;
            $lastModifyDateTimeCategory->description = $description;

        }
        $lastModifyDateTimeCategory->value = $value;

        $lastModifyDateTimeCategory->save();
    }
    private function getOption($name){
        $lastModifyDateTimeCategory = OptionModel::where('name',$name)->first();
        if($lastModifyDateTimeCategory){
            return $lastModifyDateTimeCategory->value;
        }
        else{
            return null;
        }
    }
}

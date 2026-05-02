<?php

namespace App\Http\Controllers\Admin\Address;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

use App\Imports\AddressImport;

use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\AddressBlockModel;

use App\Http\Controllers\Admin\General\AdminContentManeger;
class AddressImportController extends AdminContentManeger
{

    function __construct(){

    }
    public function importAddress(){
        $rows = Excel::toArray([], 'assets/files/danh_sach_don_vi_hanh_chinh_27_04_2022.xlsx');
        foreach ($rows[0] as $key => $row)
        {
            if($key > 0){

                $city = AddressCityModel::where('code', $row[1])->first();
                if(!$city){
                    $city = new AddressCityModel();
                    $city->name = $row[0];
                    $city->code = $row[1];
                    $city->save();
                }

                $dictrict = AddressDictrictModel::where('code', $row[3])->first();
                if(!$dictrict){
                    $dictrict = new AddressDictrictModel();
                    $dictrict->name = $row[2];
                    $dictrict->code = $row[3];
                    $dictrict->id_city = $city->id;
                    $dictrict->save();
                }

                if($row[4] && $row[5]){
                    $block = AddressBlockModel::where('code', $row[5])->first();
                    if(!$block){
                        $block = new AddressBlockModel();
                        $block->name = $row[4];
                        $block->code = $row[5];
                        $block->id_dictrict = $dictrict->id;
                        $block->save();
                    }
                }

            }

        }


    }

}

<?php
namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\AddressBlockModel;


class AddressImport implements ToCollection
{
    public function collection(Collection $rows)
    {
        foreach ($rows as $key => $row)
        {
            if($key > 0){

                $city = AddressCityModel::where('code', $row[3])->first();
                if(!$city){
                    $city = new AddressCityModel();
                    $city->name = $row[4];
                    $city->code = $row[3];
                    $city->save();
                }

                // $dictrict = AddressDictrictModel::where('code', $row[3])->first();
                // if(!$dictrict){
                //     $dictrict = new AddressDictrictModel();
                //     $dictrict->name = $row[2];
                //     $dictrict->code = $row[3];
                //     $dictrict->id_city = $city->id;
                //     $dictrict->save();
                // }

                // $block = AddressBlockModel::where('code', $row[5])->first();
                // if(!$block){
                //     $block = new AddressBlockModel();
                //     $block->name = $row[4];
                //     $block->code = $row[5];
                //     $block->id_dictrict = $dictrict->id;
                //     $block->save();
                // }

            }

        }
    }
}

?>

<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use App\Exports\Sheets\ProductAccordGroup;

use App\Models\ProductGroupsModel;
    

class ProductsData implements WithMultipleSheets
{
    use Exportable;
    /**
    * @return \Illuminate\Support\Collection
    */
    public function sheets(): array
    {
        $sheets = [];

        $groups = ProductGroupsModel::where('display',1)->get();
        if(count($groups)>0){
            foreach($groups as $group){
                $sheets[$group->name] = new ProductAccordGroup($group);
            }
        }

        return $sheets;
    }

    public function properties(): array
    {
        return [
            'creator' => Auth::user()->first_name.' '. Auth::user()->last_name,
        ];
    }
}

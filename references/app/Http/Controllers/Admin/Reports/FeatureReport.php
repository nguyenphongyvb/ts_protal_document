<?php
namespace App\Http\Controllers\Admin\Reports;

use Illuminate\Http\Request;

use Maatwebsite\Excel\Facades\Excel;
use App\Exports\Sheets\WarehouseState;

use App\Http\Controllers\Front\General\FrontContentManeger;
class FeatureReport extends FrontContentManeger
{
    function __construct(){
    }

    public function getWarehouseState(Request $request)
    {
        return Excel::download(new WarehouseState(), 'bao-cao-tinh-trang-san-pham.xlsx');
    }
}

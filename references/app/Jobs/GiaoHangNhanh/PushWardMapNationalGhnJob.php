<?php

namespace App\Jobs\GiaoHangNhanh;

use App\Models\AddressBlockModel;
use App\Models\AddressDictrictModel;
use App\Models\GiaoHangNhanhMapWardsModel;
use App\Models\GiaoHangNhanhWardsModel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\Ghn\StripUniCodeTrait;
use Illuminate\Support\Facades\Log;

class PushWardMapNationalGhnJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $districtsMap;
    use StripUniCodeTrait;
    /**
     * Create a new job instance.
     *
     * @param  int  $iteration
     * @return void
     */
    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 300;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 2;



    public function __construct($districtsMap)
    {
        $this->districtsMap = $districtsMap;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $nationDistrict = AddressDictrictModel::where('code', $this->districtsMap->national_district_code)->first();
        $nationDistricts = AddressDictrictModel::where('code', $this->districtsMap->national_district_code)->get();
        $rawghnWards = GiaoHangNhanhWardsModel::where('district_id', $this->districtsMap->ghn_district_code)->get();
        $rawnationalWards = AddressBlockModel::where('id_dictrict', $nationDistrict->id)->get();
        $nationalWards = [];
        $ghnWards = [];
        foreach ($rawnationalWards as $nationalWard) {
            $nationalWards[] = $this->stripUnicode($nationalWard->name);
        }
        foreach ($rawghnWards as $ghnWard) {
            $ghnWards[] = $this->stripUnicode($ghnWard->ward_name);
        }
        $notMap = [];
        foreach ($nationalWards as  $nationalWardsNameKey => $nationalWardsName) {
            $isMapp = false;
            foreach ($ghnWards as $ghnWardsNameKey => $ghnWardsName) {
                if ($nationalWardsName === $ghnWardsName) {
                    $nicename["ward_name"] = $rawnationalWards[$nationalWardsNameKey]->name;
                    $nicename["ward_national_code"] = $rawnationalWards[$nationalWardsNameKey]->code;
                    $nicename["ward_ghn_code"] = $rawghnWards[$ghnWardsNameKey]->ward_code;
                    $nicename["district_map_id"] = $this->districtsMap->id;
                    $isMapp = true;
                    $mappingRecord = GiaoHangNhanhMapWardsModel::where('ward_national_code', $nicename["ward_national_code"])->first();
                    if (!$mappingRecord) {
                        $mappingRecord = new GiaoHangNhanhMapWardsModel();
                    }
                    $mappingRecord->ward_name = $nicename["ward_name"];
                    $mappingRecord->ward_national_code = $nicename["ward_national_code"];
                    $mappingRecord->ward_ghn_code = $nicename["ward_ghn_code"];
                    $mappingRecord->district_map_id = $nicename["district_map_id"];
                    $mappingRecord->save();
                }else {
                    $nationalWardsName =  str_replace(["xa", "thitran", "phuong","0"], "", $nationalWardsName);
                    $nationalWardsName =  str_replace(["thitranthuba"], "thitranthu3", $nationalWardsName);
                    $ghnWardsName =  str_replace(["thitranthu3"], "thitranthuba", $ghnWardsName);
                    $ghnWardsName =  str_replace(["xa", "thitran", "phuong"], "", $ghnWardsName);
                    $ghnWardsNamesChange = array(
                        "nonglay" => "noonglay",
                        "nanguu" => "nanghiu",
                        "haichau2" => "haichauii",
                        "zuoih" => "zuoich",
                        "thonmon" => "thommon",
                        "dleyang" => "dlieyang",
                        "duong10" => "duong1"
                    );
                    $ghnWardsName = str_replace(array_keys($ghnWardsNamesChange), array_values($ghnWardsNamesChange), $ghnWardsName);
                    if ($nationalWardsName === $ghnWardsName) {
                        $nicename["ward_name"] = $rawnationalWards[$nationalWardsNameKey]->name;
                        $nicename["ward_national_code"] = $rawnationalWards[$nationalWardsNameKey]->code;
                        $nicename["ward_ghn_code"] = $rawghnWards[$ghnWardsNameKey]->ward_code;
                        $nicename["district_map_id"] = $this->districtsMap->id;
                        $isMapp = true;
                        $mappingRecord = GiaoHangNhanhMapWardsModel::where('ward_national_code', $nicename["ward_national_code"])->first();
                        if (!$mappingRecord) {
                            $mappingRecord = new GiaoHangNhanhMapWardsModel();
                        }
                        $mappingRecord->ward_name = $nicename["ward_name"];
                        $mappingRecord->ward_national_code = $nicename["ward_national_code"];
                        $mappingRecord->ward_ghn_code = $nicename["ward_ghn_code"];
                        $mappingRecord->district_map_id = $nicename["district_map_id"];
                        $mappingRecord->save();
                    }
                }
            }
            if ($isMapp === false) {
                $notMap[] = $rawnationalWards[$nationalWardsNameKey];
            }
        }
    }
}

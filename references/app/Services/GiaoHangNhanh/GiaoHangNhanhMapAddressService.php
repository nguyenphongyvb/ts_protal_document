<?php

namespace App\Services\GiaoHangNhanh;

use App\Api\GiaoHang\GiaoHangNhanh;
use App\Jobs\GiaoHangNhanh\PushWardMapNationalGhnJob;
use App\Models\AddressBlockModel;
use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\GiaoHangNhanhCityModel;
use App\Models\GiaoHangNhanhDistrictModel;
use App\Models\GiaoHangNhanhMapCityModel;
use App\Models\GiaoHangNhanhMapDistrictModel;
use App\Models\GiaoHangNhanhWardsModel;
use App\Services\GiaoHangNhanh\StripUniCodeTrait;
use Illuminate\Support\Facades\Log;
class GiaoHangNhanhMapAddressService
{
    use StripUniCodeTrait;
    public GiaoHangNhanh $GiaoHangNhanh;
    public function __construct()
    {
        $this->GiaoHangNhanh = new GiaoHangNhanh();
    }
    //map city
    private function getNameCitiesNational()
    {
        $nationalCityNames = [];
        $rawNationalCityNames = AddressCityModel::get();
        foreach ($rawNationalCityNames as $rawNationalCityName) {
            $nationalCityNames[] = $this->stripUnicode($rawNationalCityName->name);
        }
        return $nationalCityNames;
    }
    private function getNameCitiesGHN()
    {
        $ghnCityNames = [];
        $rawGhnCityNames = GiaoHangNhanhCityModel::get();
        foreach ($rawGhnCityNames as $rawGhnCityName) {
            $ghnCityNames[] = $this->stripUnicode($rawGhnCityName->province_name);
        }
        return $ghnCityNames;
    }
    public function compareCityNames()
    {
        $niceName = [];
        $niceNames = [];
        $ghnCityNames = $this->getNameCitiesGHN();
        $nationalCityNames = $this->getNameCitiesNational();
        $rawNationalCityNames = AddressCityModel::get();
        $rawGhnCityNames = GiaoHangNhanhCityModel::get();
        foreach ($nationalCityNames as $nationalCityNameKey => $nationalCityName) {
            foreach ($ghnCityNames as $ghnCityNameKey => $GHNCityName) {
                if (stripos($nationalCityName, $GHNCityName) !== false) {
                    $niceName["name"] = $rawNationalCityNames[$nationalCityNameKey]->name;
                    $niceName["national_code"] = $rawNationalCityNames[$nationalCityNameKey]->code;
                    $niceName["ghn_code"] = $rawGhnCityNames[$ghnCityNameKey]->province_id;
                    array_push($niceNames, $niceName);
                }
            }
        }
        return $niceNames;
    }
    public function saveCitiesMap($niceNames)
    {
        foreach ($niceNames as $niceName) {
            $mappingRecord = GiaoHangNhanhMapCityModel::where('national_code', $niceName["national_code"])->first();
            if (!$mappingRecord) {
                $mappingRecord = new GiaoHangNhanhMapCityModel();
            }
            $mappingRecord->name = $niceName["name"];
            $mappingRecord->national_code = $niceName["national_code"];
            $mappingRecord->ghn_code = $niceName["ghn_code"];
            $mappingRecord->save();
        }
    }
    //map district
    public function ghnMapDistrict()
    {
        $citiesMap = GiaoHangNhanhMapCityModel::get();
        $niceNames = [];
        foreach ($citiesMap as $city) {
            $nationalCity = AddressCityModel::where("code", $city->national_code)->first();
            $rawNationalDistricts = AddressDictrictModel::where('id_city', $nationalCity->id)->get();
            $rawGhnDistricts = GiaoHangNhanhDistrictModel::where('province_id', $city->ghn_code)->get();
            $niceName = [];
            $nationalDistricts = [];
            $ghnDistricts = [];
            foreach ($rawNationalDistricts as $rawnationalCityName) {
                $nationalDistricts[] = $this->stripUnicode($rawnationalCityName->name);
            }
            foreach ($rawGhnDistricts as $rawGhnCityName) {
                $ghnDistricts[] = $this->stripUnicode($rawGhnCityName->district_name);
            }
            foreach ($nationalDistricts as  $nationalDistrictNameKey => $nationalDistrictName) {
                $isMapp = false;
                foreach ($ghnDistricts as $ghnDistrictNameKey => $ghnDistrictName) {
                    if ($nationalDistrictName === $ghnDistrictName) {
                        $niceName["ghn_district_code"] = $rawGhnDistricts[$ghnDistrictNameKey]->district_id;
                        $niceName["national_city_code"] = $rawNationalDistricts[$nationalDistrictNameKey]->id_city;
                        $niceName["national_district_code"] = $rawNationalDistricts[$nationalDistrictNameKey]->code;
                        $niceName["ghn_city_code"] =  $rawGhnDistricts[$ghnDistrictNameKey]->province_id;
                        $niceName["national_district_name"] = $rawNationalDistricts[$nationalDistrictNameKey]->name;
                        $niceName["ghn_district_name"] = $rawGhnDistricts[$ghnDistrictNameKey]->district_name;
                        array_push($niceNames, $niceName);
                        $isMapp = true;
                        unset($nationalDistricts[$nationalDistrictNameKey]);
                        unset($ghnDistricts[$ghnDistrictNameKey]);
                    }
                }
                if ($isMapp === false) {
                    $notMap[] = $this->stripUnicode($rawNationalDistricts[$nationalDistrictNameKey]->name);
                }
            }
            if ($nationalDistricts) {
                foreach ($nationalDistricts as $nationalDistrictNameKey => $nationalDistrictName) {
                    $nationalDistrictName = str_replace(["thanhpho", "thixa", "huyen", 'dao'], "", $nationalDistrictName);
                    $nationalDistrictName = str_replace('y', 'i', $nationalDistrictName);
                    $nationalDistrictName = str_replace('k', 'c', $nationalDistrictName);
                    $nationalDistricts[$nationalDistrictNameKey] = $nationalDistrictName;
                }
                foreach ($ghnDistricts as $ghnDistrictNameKey => $ghnDistrictName) {
                    $ghnDistrictName = str_replace(["thanhpho", "thixa", "huyen", 'dao'], "", $ghnDistrictName);
                    $ghnDistrictName = str_replace('y', 'i', $ghnDistrictName);
                    $ghnDistrictName = str_replace('k', 'c', $ghnDistrictName);
                    $ghnDistricts[$ghnDistrictNameKey] = $ghnDistrictName;
                }
                Log::info("national: ");
                Log::info($nationalDistricts);
                Log::info("ghn: ");
                Log::info($ghnDistricts);
                foreach ($nationalDistricts as  $nationalDistrictNameKey => $nationalDistrictName) {

                    $isMapp = false;
                    foreach ($ghnDistricts as $ghnDistrictNameKey => $ghnDistrictName) {
                        if ($nationalDistrictName === $ghnDistrictName) {
                            $niceName["ghn_district_code"] = $rawGhnDistricts[$ghnDistrictNameKey]->district_id;
                            $niceName["national_city_code"] = $rawNationalDistricts[$nationalDistrictNameKey]->id_city;
                            $niceName["national_district_code"] = $rawNationalDistricts[$nationalDistrictNameKey]->code;
                            $niceName["ghn_city_code"] =  $rawGhnDistricts[$ghnDistrictNameKey]->province_id;
                            $niceName["national_district_name"] = $rawNationalDistricts[$nationalDistrictNameKey]->name;
                            $niceName["ghn_district_name"] = $rawGhnDistricts[$ghnDistrictNameKey]->district_name;
                            array_push($niceNames, $niceName);
                            $isMapp = true;
                            unset($nationalDistricts[$nationalDistrictNameKey]);
                            unset($ghnDistricts[$ghnDistrictNameKey]);
                        }
                    }
                }
            }
        }
        foreach ($niceNames as $key => $niceName) {
            $mappingRecord = GiaoHangNhanhMapDistrictModel::where('national_district_code', $niceName["national_district_code"])->first();
            if (!$mappingRecord) {
                $mappingRecord = new GiaoHangNhanhMapDistrictModel();
            }
            $mappingRecord->ghn_district_code = $niceName["ghn_district_code"];
            $mappingRecord->national_city_code = $niceName["national_city_code"];
            $mappingRecord->ghn_city_code = $niceName["ghn_city_code"];
            $mappingRecord->name_district = $niceName["national_district_name"];
            $mappingRecord->national_district_code = $niceName["national_district_code"];
            $mappingRecord->save();
        }
        return $niceNames;
    }
    //map district
    public function ghnMapWards()
    {
        $districtsMaps = GiaoHangNhanhMapDistrictModel::get();
        $niceNames = [];
        foreach ($districtsMaps as $districtsMap) {
            $rawGhnWards = GiaoHangNhanhWardsModel::where('district_id', $districtsMap->ghn_district_code)->get();
            $rawNationalWards = AddressBlockModel::where('id_dictrict', $districtsMap->national_district_code)->get();
            $niceName = [];
            $nationalWards = [];
            $ghnWards = [];
            $notMap = [];
            foreach ($rawNationalWards as $nationalWard) {
                $nationalWards[] = $this->stripUnicode($nationalWard->name);
            }
            foreach ($rawGhnWards as $ghnWard) {
                $ghnWards[] = $this->stripUnicode($ghnWard->ward_name);
            }
            foreach ($nationalWards as  $nationalWardsNameKey => $nationalWardsName) {
                $isMapp = false;
                foreach ($ghnWards as $ghnWardsNameKey => $ghnWardsName) {
                    if ($nationalWardsName === $ghnWardsName) {
                        $niceName["ward_name"] = $rawNationalWards[$nationalWardsNameKey]->name;
                        $niceName["ward_national_code"] = $rawNationalWards[$nationalWardsNameKey]->code;
                        $niceName["ward_ghn_code"] = $rawGhnWards[$ghnWardsNameKey]->ward_code;
                        $niceName["district_map_id"] = $districtsMap->id;
                        array_push($niceNames, $niceName);
                        $isMapp = true;
                    }
                }
                if ($isMapp === false) {
                    $notMap[] = $this->stripUnicode($rawNationalWards[$nationalWardsNameKey]);
                }
            }
        }
        return  $niceNames;
    }
    public function pushWardMapJob()
    {
        $districtsMaps = GiaoHangNhanhMapDistrictModel::get();
        foreach ($districtsMaps as $districtsMap) {
            PushWardMapNationalGhnJob::dispatch($districtsMap);
        }
    }
}

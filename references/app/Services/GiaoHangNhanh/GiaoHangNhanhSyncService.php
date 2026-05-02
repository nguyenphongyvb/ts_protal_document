<?php

namespace App\Services\GiaoHangNhanh;

use App\Api\GiaoHang\GiaoHangNhanh;
use App\Jobs\GiaoHangNhanh\PushWardGiaoHangNhanhJob;
use App\Models\GiaoHangNhanhCityModel;
use App\Models\GiaoHangNhanhDistrictModel;
use Illuminate\Support\Facades\Log;

class GiaoHangNhanhSyncService
{
    public GiaoHangNhanh $giaoHangNhanh;
    public function __construct()
    {
        $this->giaoHangNhanh = new GiaoHangNhanh();
    }
    public function getNhanhCity()
    {
        $array = [];
        $array = $this->giaoHangNhanh->getCityProvince();
        return $array;
    }
    public function buildDataCity($cities)
    {
        $cityBuilds = [];
        foreach ($cities['data'] as $city) {
            $citybuild = [
                'province_id' => $city['ProvinceID'],
                'province_code' => $city['Code'],
                'province_name' => $city['ProvinceName'],
            ];
            array_push($cityBuilds, $citybuild);
        }
        return $cityBuilds;
    }
    public function getNhanhDistrict()
    {
        $array = [];
        $array = $this->giaoHangNhanh->getDistrict();
        return $array;
    }
    public function buildDataDistrict($Districts)
    {
        $districtsBuilds = [];
        foreach ($Districts['data'] as $district) {
            $districtBuild = [
                'district_id' => $district['DistrictID'],
                'district_name' => $district['DistrictName'],
                'province_id' => $district['ProvinceID'],
            ];
            array_push($districtsBuilds, $districtBuild);
        }
        return $districtsBuilds;
    }

    public function saveCities($allCitysProvinces)
    {
        foreach ($allCitysProvinces as $province) {
            $giaoHangNhanhCity = GiaoHangNhanhCityModel::where('province_id', $province["province_id"])->first();
            if (!$giaoHangNhanhCity) {
                $giaoHangNhanhCity = new GiaoHangNhanhCityModel();
            }
            $giaoHangNhanhCity->province_id = $province["province_id"];
            $giaoHangNhanhCity->province_code = $province["province_code"];
            $giaoHangNhanhCity->province_name = $province["province_name"];
            $giaoHangNhanhCity->save();
        }
    }
    public function saveDistricts($allDistricts)
    {
        foreach ($allDistricts as $district) {
            $giaoHangNhanhDistricts = GiaoHangNhanhDistrictModel::where('district_id', $district["district_id"])->first();
            if (!$giaoHangNhanhDistricts) {
                $giaoHangNhanhDistrict = new GiaoHangNhanhDistrictModel();
            }
            $giaoHangNhanhDistrict->district_id = $district["district_id"];
            $giaoHangNhanhDistrict->district_name = $district["district_name"];
            $giaoHangNhanhDistrict->province_id = $district["province_id"];
            $giaoHangNhanhDistrict->save();
        }
    }
    private function getAllDistrictId()
    {
        $data = $this->getNhanhDistrict()['data'];
        $datanon = [];
        foreach ($data as $dt) {
            array_push($datanon, $dt['DistrictID']);
        }
        return ($datanon);
    }
    public function pushWardJob(){
        $allDistrictsID = $this->getAllDistrictId();
        foreach ($allDistrictsID  as $district) {
           PushWardGiaoHangNhanhJob::dispatch($district);
        }
    }
}

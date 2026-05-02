<?php

namespace App\Services\ViettelPost;

use App\Api\GiaoHang\ViettelPost;
use App\Contracts\ViettelPost\ViettelPostDistrictServiceConstract;
use App\Models\AddressCityModel;
use App\Models\AddressDictrictModel;
use App\Models\ViettelMapNationalCodeDistrictModel;
use App\Models\ViettelMapNationalCodeModel;
use App\Models\ViettelPostDistrictsModel;

class ViettelPostgetDistrictService implements ViettelPostDistrictServiceConstract
{
    use StripUniCodeTrait;
    public ViettelPost $ViettelPost;
    public function __construct()
    {
        $this->ViettelPost = new ViettelPost();
    }
    public function getDistrictProvince($provinceld)
    {
        return $this->ViettelPost->getDistrictProvince($provinceld);
    }
    public function getAllDistrictProvinces()
    {
        $districts = [];
        for ($i = 1; $i <= 65; $i++) {
            $data = $this->ViettelPost->getDistrictProvince($i);
            $data = json_decode($data, 1);
            if (isset($data['data'])) {
                $district = $data['data'];
                $districts = array_merge($districts, $district);
            }
            if ($i % 10 == 0) {
                sleep(1);
            }
        }
        return $districts;
    }

    private function buildData($districts)
    {
        $district = [];
        foreach ($districts as $dt) {
            $district[] = [
                'district_id' => $dt['DISTRICT_ID'],
                'district_name' => $dt['DISTRICT_NAME'],
                'province_id' => $dt['PROVINCE_ID'],
                'district_value' => $dt['DISTRICT_VALUE'],
            ];
        }
        return $district;
    }
    public function saveDistrict($data)
    {
        ViettelPostDistrictsModel::insert($data);
    }
    public function ViettelPost_Map_District()
    {
        $citiesMap = ViettelMapNationalCodeModel::get();
        $nicenames = [];

        foreach ($citiesMap as $city) {

            $nationalCity = AddressCityModel::where("code", $city->national_code)->first();
            //Lấy được mã tỉnh thành tương ứng , sau đó lấy ra 2 mảng với nhau bằng database
            $rawnationalDistricts = AddressDictrictModel::where('id_city', $nationalCity->id)->get();
            $rawviettelPostDistricts = ViettelPostDistrictsModel::where('province_id', $city->viettelpost_code)->get();

            $nicename = [];
            $nationalDistricts = [];
            $viettelPostDistricts = [];

            foreach ($rawnationalDistricts as $rawnationalCityName) {
                $nationalDistricts[] = $this->stripUnicode($rawnationalCityName->name);
            }
            foreach ($rawviettelPostDistricts as $rawVietPostCityName) {
                $viettelPostDistricts[] = $this->stripUnicode($rawVietPostCityName->district_name);
            }
            // dc

            foreach ($nationalDistricts as  $nationalDistrictNameKey => $nationalDistrictName) {
                $isMapp = false;
                foreach ($viettelPostDistricts as $VietPostDistrictNameKey => $VietPostDistrictName) {
                    if ($nationalDistrictName === $VietPostDistrictName) {
                        $nicename["viettelpost_district_code"] = $rawviettelPostDistricts[$VietPostDistrictNameKey]->district_id;
                        $nicename["national_city_code"] = $rawnationalDistricts[$nationalDistrictNameKey]->code;
                        $nicename["national_district_code"] = $rawnationalDistricts[$nationalDistrictNameKey]->code;
                        $nicename["viettelpost_city_code"] =  $rawviettelPostDistricts[$VietPostDistrictNameKey]->province_id;
                        $nicename["national_district_name"] = $rawnationalDistricts[$nationalDistrictNameKey]->name;
                        $nicename["viettelpost_district_name"] = $rawviettelPostDistricts[$VietPostDistrictNameKey]->district_name;
                        array_push($nicenames, $nicename);
                        $isMapp = true;
                        unset($nationalDistricts[$nationalDistrictNameKey]);
                        unset($viettelPostDistricts[$VietPostDistrictNameKey]);
                    }
                }
                if ($isMapp === false) {
                    $notMap[] = $rawnationalDistricts[$nationalDistrictNameKey]->name;
                }
            }

            if ($nationalDistricts) {

                foreach ($nationalDistricts as $nationalDistrictNameKey => $nationalDistrictName) {
                    $nationalDistrictName = str_replace(["thanhpho", "thixa", "huyen", 'dao'], "", $nationalDistrictName);
                    $nationalDistrictName = str_replace('y', 'i', $nationalDistrictName);
                    $nationalDistrictName = str_replace('k', 'c', $nationalDistrictName);
                    $nationalDistricts[$nationalDistrictNameKey] = $nationalDistrictName;
                }
                foreach ($viettelPostDistricts as $VietPostDistrictNameKey => $VietPostDistrictName) {
                    $VietPostDistrictName = str_replace(["thanhpho", "thixa", "huyen", 'dao'], "", $VietPostDistrictName);
                    $VietPostDistrictName = str_replace('y', 'i', $VietPostDistrictName);
                    $VietPostDistrictName = str_replace('k', 'c', $VietPostDistrictName);
                    $viettelPostDistricts[$VietPostDistrictNameKey] = $VietPostDistrictName;
                }

                foreach ($nationalDistricts as  $nationalDistrictNameKey => $nationalDistrictName) {

                    $isMapp = false;
                    foreach ($viettelPostDistricts as $VietPostDistrictNameKey => $VietPostDistrictName) {
                        if ($nationalDistrictName === $VietPostDistrictName) {
                            $nicename["viettelpost_district_code"] = $rawviettelPostDistricts[$VietPostDistrictNameKey]->district_id;
                            $nicename["national_city_code"] = $rawnationalDistricts[$nationalDistrictNameKey]->code;
                            $nicename["national_district_code"] = $rawnationalDistricts[$nationalDistrictNameKey]->code;
                            $nicename["viettelpost_city_code"] =  $rawviettelPostDistricts[$VietPostDistrictNameKey]->province_id;
                            $nicename["national_district_name"] = $rawnationalDistricts[$nationalDistrictNameKey]->name;
                            $nicename["viettelpost_district_name"] = $rawviettelPostDistricts[$VietPostDistrictNameKey]->district_name;
                            array_push($nicenames, $nicename);
                            $isMapp = true;
                            unset($nationalDistricts[$nationalDistrictNameKey]);
                            unset($viettelPostDistricts[$VietPostDistrictNameKey]);
                        }
                    }
                }
            }
        }
        foreach ($nicenames as $key => $nicename) {
            $mappingRecord = ViettelMapNationalCodeDistrictModel::where('national_district_code', $nicename["national_district_code"])->first();
            if (!$mappingRecord) {
                $mappingRecord = new ViettelMapNationalCodeDistrictModel();
            }
            $mappingRecord->viettelpost_district_code = $nicename["viettelpost_district_code"];
            $mappingRecord->national_city_code = $nicename["national_city_code"];
            $mappingRecord->viettelpost_city_code = $nicename["viettelpost_city_code"];
            $mappingRecord->name_district = $nicename["national_district_name"];
            $mappingRecord->national_district_code = $nicename["national_district_code"];
            $mappingRecord->save();
        }
    }
}

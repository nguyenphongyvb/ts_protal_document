<?php

namespace App\Services\ViettelPost;

use App\Models\ViettelPostCitiesModel;
use App\Api\GiaoHang\ViettelPost;
use App\Contracts\ViettelPost\ViettelPostCitiesServiceConstract;
use App\Contracts\ViettelPost\ViettelPostMapNationalViettelCityServiceConstract;
use App\Models\AddressCityModel;
use App\Models\ViettelMapNationalCodeModel;

class ViettelPostgetCitiesService implements ViettelPostCitiesServiceConstract
{
    use StripUniCodeTrait;

    public ViettelPost $ViettelPost;
    public function __construct()
    {
        $this->ViettelPost = new ViettelPost();
    }
    public function getCityProvince($provinceld)
    {
        return $this->ViettelPost->getCityProvince($provinceld);
    }

    public function getAllCitysProvinces()
    {
        return json_decode($this->getCityProvince("0"), 1);
    }
    private function buildData($ViettelPostformat)
    {
        $standardData = [];
        $standardData["province_id"] = $ViettelPostformat["PROVINCE_ID"];
        $standardData["province_code"] = $ViettelPostformat["PROVINCE_CODE"];
        $standardData["province_name"] = $ViettelPostformat["PROVINCE_NAME"];
        return $standardData;
    }
    public function saveCities($allCitysProvinces)
    {
        foreach ($allCitysProvinces as $province) {
            $provinceData = $this->buildData($province);
            $ViettelPostCity = ViettelPostCitiesModel::where('province_id', $provinceData["province_id"])->first();
            if (!$ViettelPostCity) {
                $ViettelPostCity = new ViettelPostCitiesModel();
            }
            $ViettelPostCity->province_id = $provinceData["province_id"];
            $ViettelPostCity->province_code = $provinceData["province_code"];
            $ViettelPostCity->province_name = $provinceData["province_name"];
            $ViettelPostCity->save();
        }
    }

    // map viettelpostCity vs NationalCity------------------------------------
    public function getfullCityNational()
    {
        return $rawNationalCityNames = AddressCityModel::get();
    }
    public function getfullCityViettelPost()
    {
        return $rawVietPostCityNames = ViettelPostCitiesModel::get();
    }
    public function getNameCitiesViettelPost()
    {
        $VietPostCityNames = [];
        $rawVietPostCityNames = $this->getfullCityViettelPost();
        foreach ($rawVietPostCityNames as $rawVietPostCityName) {
            $VietPostCityNames[] = $this->stripUnicode($rawVietPostCityName->province_name);
        }
        return $VietPostCityNames;
    }
    public function getNameCitiesNational()
    {
        $nationalCityNames = [];
        $rawNationalCityNames = $this->getfullCityNational();
        foreach ($rawNationalCityNames as $rawNationalCityName) {
            $nationalCityNames[] = $this->stripUnicode($rawNationalCityName->name);
        }
        return $nationalCityNames;
    }
    public function compareCitiesName()
    {
        $nicename = [];
        $nicenames = [];
        $VietPostCityNames = $this->getNameCitiesViettelPost();
        $nationalCityNames = $this->getNameCitiesNational();
        $rawNationalCityNames = $this->getfullCityNational();
        $rawVietPostCityNames = $this->getfullCityViettelPost();

        foreach ($nationalCityNames as $nationalCityNameKey => $nationalCityName) {
            foreach ($VietPostCityNames as $VietPostCityNameKey => $VietPostCityName) {
                if (stripos($nationalCityName, $VietPostCityName) !== false) {
                    $nicename["name"] = $rawVietPostCityNames[$VietPostCityNameKey]->province_name;
                    $nicename["national_code"] = $rawNationalCityNames[$nationalCityNameKey]->code;
                    $nicename["viettelpost_code"] = $rawVietPostCityNames[$VietPostCityNameKey]->province_id;
                    array_push($nicenames, $nicename);
                }
            }
        }
        return $nicenames;
    }

    public function saveCitiesMap($nicenames)
    {
        foreach ($nicenames as $nicename) {
            $mappingRecord = ViettelMapNationalCodeModel::where('national_code', $nicename["national_code"])->first();
            if (!$mappingRecord) {
                $mappingRecord = new ViettelMapNationalCodeModel();
            }
            $mappingRecord->name = $nicename["name"];
            $mappingRecord->national_code = $nicename["national_code"];
            $mappingRecord->viettelpost_code = $nicename["viettelpost_code"];

            $mappingRecord->save();
        }
    }
    // end map ViettelpostCity vs nationalCode City
}

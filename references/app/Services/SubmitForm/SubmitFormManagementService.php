<?php

namespace App\Services\SubmitForm;

use App\Models\SubmitFormLogModel;
use App\Models\SubmitFormRestrictionModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Calculation\Logical\Boolean;

class SubmitFormManagementService
{
    public function __construct()
    {
    }
    public function addSubmitForm($ip)
    {
        $currentTime = Carbon::now();
        $hour = $currentTime->hour;
        $minute = $currentTime->minute;
        $second = $currentTime->second;
        $submitAt = $hour * 3600 + $minute * 60 + $second;

        $newRecordSubmit = new SubmitFormLogModel();
        $newRecordSubmit->ip = $ip;
        $newRecordSubmit->time = $submitAt;
        $newRecordSubmit->save();
        $this->activeRestriction($ip);
    }
    public function resetSubmitTimes()
    {
        SubmitFormLogModel::truncate();
        SubmitFormRestrictionModel::truncate();
    }
    public function countSubmitTimes($ip, $duration = 1)
    {

        $currentTime = Carbon::now();
        $hour = $currentTime->hour;
        $minute = $currentTime->minute;
        $second = $currentTime->second;
        $submitAt = $hour * 3600 + $minute * 60 + $second;
        $count = SubmitFormLogModel::where('ip', $ip)
            ->where('time', '<=', $submitAt)
            ->where('time', '>=', ($submitAt - 60))
            ->count();
        return $count;
    }
    public function isHighFrequentlySubmit($ip, $limit = 20)
    {
        if ($this->countSubmitTimes($ip) >= $limit) {
            return true;
        }
        return false;
    }

    public function activeRestriction($ip)
    {
        if ($this->isHighFrequentlySubmit($ip)) {
            $restrictionIp = SubmitFormRestrictionModel::where('ip', $ip)->first();
            if (!$restrictionIp) {
                $restrictionIp = new SubmitFormRestrictionModel();
                $restrictionIp->ip = $ip;
            }
            $restrictionIp->restrict_status = 'active';
            $restrictionIp->save();
        }
    }
    public function isActiveCaptcha($ip){
        $restrictionIp = SubmitFormRestrictionModel::where('ip', $ip)->first();
        if($restrictionIp && $restrictionIp->restrict_status == 'active'){
            return true;
        }
        return false;
    }
}

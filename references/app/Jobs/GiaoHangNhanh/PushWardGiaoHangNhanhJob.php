<?php

namespace App\Jobs\GiaoHangNhanh;

use App\Api\GiaoHang\GiaoHangNhanh;
use App\Models\GiaoHangNhanhWardsModel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PushWardGiaoHangNhanhJob implements ShouldQueue
{

    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $district;

    /**
     * Create a new job instance.
     *
     * @param  int  $iteration
     * @return void
     */
    public $tries = 2;

    public GiaoHangNhanh $giaoHangNhanh;

    public function __construct($district)
    {
        $this->giaoHangNhanh = new GiaoHangNhanh();
        $this->district = $district;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $data = $this->giaoHangNhanh->getWard($this->district);
        if ($data['data'] != null) {
            foreach ($data['data'] as $dt) {
                $ward = [];
                $ward = [
                    'district_id' => $dt['DistrictID'],
                    'ward_code' => $dt['WardCode'],
                    'ward_name' => $dt['WardName']
                ];
                $giaoHangNhanhWards = GiaoHangNhanhWardsModel::where('ward_code', $ward['ward_code'])->first();
                if (!$giaoHangNhanhWards) {
                    $giaoHangNhanhWard = new GiaoHangNhanhWardsModel();
                }
                $giaoHangNhanhWard->district_id = $ward['district_id'];
                $giaoHangNhanhWard->ward_name = $ward['ward_name'];
                $giaoHangNhanhWard->ward_code = $ward['ward_code'];
                $giaoHangNhanhWard->save();
                Log::info($ward);
            }
        }
    }
}

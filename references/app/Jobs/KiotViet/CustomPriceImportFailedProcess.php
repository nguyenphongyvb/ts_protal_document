<?php

namespace App\Jobs\KiotViet;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\OptionModel;
use Mail;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;


class CustomPriceImportFailedProcess implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $configName;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($configName)
    {
        $this->configName = $configName;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        $value = OptionModel::getValue($this->configName);
        if (!$value) {
            throw new \Exception("config value không tồn tại");
        }
        $value->status = 'failed';
        OptionModel::setValue($this->configName, $value);
        Log::info("đồng bộ thất bại: " . $this->configName);

        if (Storage::exists($value->filePath)) {
            Storage::delete($value->filePath);
        }
        // send mail
        $to_title = config('app.name') . ": Đồng Bộ Giá Kiot Thất Bại";
        $to_name = "Quản Trị Viên";
        $data = [];
        $permitUsers = User::unlockListuser(999);
        foreach ($permitUsers as $permitUser) {
            $mailList[] = $permitUser->email;
        }

        Mail::send('admin.components.productseditcustomprice.mails.custom_syncfile_failed', $data, function ($message) use ($mailList, $to_title, $to_name) {
            $message->to($mailList, $to_name)
                ->subject($to_title);
        });
    }
}

<?php

namespace App\Jobs\KiotViet;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\OptionModel;
use Mail;
use App\Models\User;
use Illuminate\Support\Facades\Storage;


class CustomPriceImportCompletedProcess implements ShouldQueue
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
        $value->status = 'done';
        OptionModel::setValue($this->configName, $value);
        Log::info("hoàn tất: " . $this->configName);

        if (Storage::exists($value->filePath)) {
            Storage::delete($value->filePath);
        }

        // send mail
        $to_title = config('app.name') . ": Đồng Bộ Giá Kiot Hoàn Tất";
        $to_name = "Quản Trị Viên";
        $data = [];
        $permitUsers = User::unlockListuser(999);
        foreach ($permitUsers as $permitUser) {
            $mailList[] = $permitUser->email;
        }

        Mail::send('admin.components.productseditcustomprice.mails.custom_syncfile_completed', $data, function ($message) use ($mailList, $to_title, $to_name) {
            $message->to($mailList, $to_name)
                ->subject($to_title);
        });
    }
}

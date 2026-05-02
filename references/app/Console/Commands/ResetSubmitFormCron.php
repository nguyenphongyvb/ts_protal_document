<?php

namespace App\Console\Commands;

use App\Services\SubmitForm\SubmitFormManagementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ResetSubmitFormCron extends Command
{
    protected $signature = 'ResetSubmitFormCron:cron';
    protected $description = 'Command ResetSubmitForm';

    private SubmitFormManagementService $SubmitFormService;
    public function __construct()
    {
        $this->SubmitFormService = new SubmitFormManagementService();

        parent::__construct();
    }
    public function handle()
    {
        try {
            Log::info("resset Submit done");
            $this->SubmitFormService->resetSubmitTimes();
        } catch (\Throwable $th) {
        }
    }
}

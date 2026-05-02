<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backup database mỗi ngày và xóa bản cũ hơn 7 ngày';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $date = Carbon::now()->format('Y-m-d');
            $fileName = "backup_{$date}.sql.gz";
            $backupDir = storage_path('app/backups');
            $backupPath = "{$backupDir}/{$fileName}";

            if (!is_dir(storage_path('app/backups'))) {
                mkdir(storage_path('app/backups'), 0755, true);
            }

            $database = env('DB_DATABASE');
            $user = env('DB_USERNAME');
            $password = env('DB_PASSWORD');
            $host = env('DB_HOST');

            $command = "/bin/mysqldump --user={$user} --password='{$password}' --host={$host} {$database} | gzip > {$backupPath}";
            exec($command . ' 2>&1', $output, $resultCode);

            if ($resultCode === 0) {
                Log::info("Backup thành công: {$fileName}");
                $this->deleteOldBackups(storage_path('app/backups'));
            } else {
                Log::error("Backup lỗi: " . implode("\n", $output));
            }
        } catch (Exception $e) {
            Log::error("Lỗi backup: " . $e->getMessage());
        }
    }

    private function deleteOldBackups($dir)
    {
        $files = glob($dir . '/*.gz');

        // Sắp xếp theo thời gian (mới nhất trước)
        usort($files, function ($a, $b) {
            return filemtime($b) - filemtime($a);
        });

        $now = time();
        $deleted = 0;

        foreach ($files as $index => $file) {
            $fileAge = $now - filemtime($file);
            $isOlderThan7Days = $fileAge > (7 * 24 * 60 * 60); // 7 ngày
            $isOverLimit = $index >= 15; // sau 15 file đầu tiên

            if ($isOlderThan7Days || $isOverLimit) {
                unlink($file);
                Log::info("🗑️ Đã xóa: " . basename($file));
                $deleted++;
            }
        }
    }
}

<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\GoogleShoppingCron::class,
        Commands\GoogleShoppingInsertAllCron::class,
        Commands\SyncModifiedKiotVietCron::class,
        Commands\FixedUpdateimageKiotVietCron::class,
        Commands\RegisterWebhookKiotVietCron::class,
        Commands\SendoSyncCategoryCron::class,
        Commands\SendoPushProductCron::class,
        Commands\SendoConvertJPGImageCron::class,
        Commands\ViettelPostCron::class,
        Commands\RemoveOutOfDateKiotVietCron::class,
        Commands\ResetSubmitFormCron::class,
        Commands\GenerateSitemap::class,
        Commands\FillTittleAnDescriptProduct::class,
        Commands\getListPriceBookCommand::class,
        Commands\FillDataToPriceForCusTomPrice::class,
        Commands\testWebhookServiceCommand::class,
        Commands\BackupDatabase::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('generate:sitemap_product_images')->daily();
        $schedule->command('generate:ratings-xml')->dailyAt('01:00');
        // $schedule->command('command:ClearProductDescriptions')->dailyAt('01:05');
        $schedule->command('command:FillTitleAndDescriptionProducts')->dailyAt('01:10');
        $schedule->command('command:GenerateSitemapNews')->hourly();

        // $schedule->command('fixedUpdateimageKiotViet:cron')
        //          ->withoutOverlapping()
        //          ->everyMinute();
        // $schedule->command('syncModifiedKiotViet:cron')
        //     ->withoutOverlapping()
        //     ->everyMinute();
        $schedule->command('googleshopping:cron')
            ->withoutOverlapping()
            ->hourly();
        $schedule->command('googleshoppinginsertall:cron')
            ->withoutOverlapping()
            ->dailyAt('00:00')
            ->days([0]);
        // $schedule->command('sendoSyncCategory:cron')
        //         ->withoutOverlapping(1)
        //         ->everyMinute();
        // $schedule->command('sendoPushProduct:cron')
        //     ->withoutOverlapping()
        //     ->dailyAt('00:00');
        // $schedule->command('tiktokPushProduct:cron')
        //     ->withoutOverlapping()
        //     ->dailyAt('02:30');

        // $schedule->command('sendoConvertJPGImageCron:cron')
        //         ->withoutOverlapping()
        //         ->everyFiveMinutes('02:14');
        // $schedule->command('registerWebhookKiotViet:cron')
        //         ->withoutOverlapping()
        //         ->dailyAt('00:00')
        //         ->days([0]);

        $schedule->command('removeOutOfDateKiotVietCron:cron')
            ->withoutOverlapping()
            ->dailyAt('03:00')
            ->days([1]);
        $schedule->command('ResetSubmitFormCron:cron')
            ->withoutOverlapping()
            ->hourly(2);
        // $schedule->command('FillDataToPriceForCusTomPrice')
        //     ->withoutOverlapping()
        //     ->everyTwoMinutes();
        $schedule->command('db:backup')->dailyAt('05:00');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}

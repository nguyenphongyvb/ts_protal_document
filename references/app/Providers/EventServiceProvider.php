<?php

namespace App\Providers;

use App\Events\NewTransactionEvent;
use App\Events\SendMailEvent;
use App\Listeners\SendCustomerEmailListener;
use App\Listeners\SendMailListener;
use App\Listeners\SendSalerEmailListener;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        NewTransactionEvent::class => [
            SendCustomerEmailListener::class,
            SendSalerEmailListener::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}

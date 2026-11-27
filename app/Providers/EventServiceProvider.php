<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            $user = $event->user;
            $existingToken = request()->input('remember_token');
            $deviceToken = !empty($existingToken)
                ? $existingToken
                : base64_encode(\Illuminate\Support\Str::random(40));

            if ($user && isset($user->id)) {
                \App\Models\User::on('envsogo_main')
                    ->where('id', $user->id)
                    ->update([
                        'remember_token' => $deviceToken,
                        'updated_at' => now(),
                    ]);
                $user->remember_token = $deviceToken;
            }

            if (session()->isStarted()) {
                session([
                    'device_session_token' => $deviceToken,
                    'logged_in_date' => now()->toDateString(),
                    'last_activity_at' => time(),
                ]);
            }
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}

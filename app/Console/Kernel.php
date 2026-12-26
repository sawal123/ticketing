<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Cache;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        $schedule->call(function () {
            Cache::put('gotik.scheduler.last_run_at', now()->toIso8601String(), now()->addHours(2));
        })->everyMinute();
        $schedule->command('tickets:release-expired --batch=100')->everyMinute()->withoutOverlapping();
        $schedule->command('queue:work database --stop-when-empty --tries=3 --timeout=60')->everyMinute()->withoutOverlapping();
        $schedule->command('events:send-reminders')->hourly()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

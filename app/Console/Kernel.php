<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('cfd:process-overdue-enrollment-approvals')
            ->hourly()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/cfd-enrollment-approvals-schedule.log'));
        $schedule->command('evaluations:post-due')
            ->hourly()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/evaluation-posting-schedule.log'));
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

<?php

use App\Services\AparWorkflow;
use App\Services\Reminders;
use App\Support\Audit;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('apar:send-reminders', function (Reminders $reminders) {
    $this->info('Reminders sent: '.$reminders->sendDaily());
})->purpose('Email reminders for APARs due soon or overdue');

Artisan::command('apar:finalise-expired', function (AparWorkflow $workflow) {
    $n = $workflow->finaliseExpired();
    if ($n) {
        Audit::log('apar.auto_finalised', "Finalised {$n} APAR(s) whose representation period ended");
    }
    $this->info("Finalised: {$n}");
})->purpose('Finalise disclosed APARs whose representation period has ended');

// Run "php artisan schedule:run" every minute (cron on RHEL, Task Scheduler on Windows).
Schedule::command('apar:finalise-expired')->dailyAt('00:30')->withoutOverlapping();
Schedule::command('apar:send-reminders')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=720')->weekly();
Schedule::command('auth:clear-resets')->daily();

<?php

use App\Mail\AlertSummaryMail;
use App\Models\User;
use App\Services\AlertService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('assets:send-alerts', function (AlertService $alertService) {
    if (! file_exists(storage_path('app/installed.lock'))) {
        $this->warn('Application is not installed yet.');

        return 0;
    }

    $recipients = User::role(['Super Admin', 'GA Admin', 'IT Asset Manager'])->get();
    if ($recipients->isEmpty()) {
        $recipients = User::role('Super Admin')->get();
    }

    $sent = 0;
    foreach ($recipients as $user) {
        $alerts = $alertService->collect($user, true);
        if ($alerts->isEmpty() || ! $user->email) {
            continue;
        }
        Mail::to($user->email)->send(new AlertSummaryMail($alerts, business_profile()));
        $sent++;
    }

    $this->info("Alert summary emails dispatched to {$sent} recipient(s).");

    return 0;
})->purpose('Send scheduled email reminders for expiring warranties, maintenance, documents, and audits');

Schedule::command('assets:send-alerts')->dailyAt('07:30');

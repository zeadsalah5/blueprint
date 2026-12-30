<?php

use App\Listeners\CheckHealth;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily rather than hourly: the reminder covers today and tomorrow, so one
// pass a morning is the whole job, and this host's cron is a shared resource.
//
// Cairo time, because 7am to a customer means 7am where they are — the
// default would send at 7am UTC, which is 9am there in summer.
Schedule::command('crm:send-visit-reminders')
    ->dailyAt('07:00')
    ->timezone('Africa/Cairo');

// After the banks open, and at an hour nobody minds being asked for money.
Schedule::command('projects:send-payment-reminders')->dailyAt('10:00')->timezone('Africa/Cairo');

Schedule::command('aftercare:send-maintenance-reminders')->dailyAt('10:10')->timezone('Africa/Cairo');
Schedule::command('aftercare:send-review-requests')->dailyAt('10:20')->timezone('Africa/Cairo');

// After the site has gone home.
Schedule::command('projects:send-report-digests')->dailyAt('19:00')->timezone('Africa/Cairo');

// Last month's index. Every night, and it works only when the month is missing.
Schedule::command('pricing:build-index')->dailyAt('04:10')->timezone('Africa/Cairo');

// Files from quote forms nobody sent.
Schedule::command('crm:prune-draft-files')->dailyAt('03:30')->timezone('Africa/Cairo');

// Dead links nobody has asked for in 90 days.
Schedule::command('seo:prune-not-found')->weekly()->timezone('Africa/Cairo');

// Visitors' addresses are not kept past 90 days.
Schedule::command('analytics:prune-visits')->dailyAt('03:40')->timezone('Africa/Cairo');

Schedule::command('notifications:prune')->dailyAt('03:50')->timezone('Africa/Cairo');
Schedule::command('realtime:prune')->dailyAt('03:45')->timezone('Africa/Cairo');

// Before the working day, and before Hostinger's own nightly jobs finish.
Schedule::command('backup:run')->dailyAt('02:30')->timezone('Africa/Cairo')
    ->when(static fn (): bool => filled(config('backup.key')));

// /up reads this, so an uptime check notices when the cron has stopped.
Schedule::call(static fn () => Cache::forever(CheckHealth::HEARTBEAT, now()->getTimestamp()))->everyMinute();

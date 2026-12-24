<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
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

// Files from quote forms nobody sent.
Schedule::command('crm:prune-draft-files')->dailyAt('03:30')->timezone('Africa/Cairo');

// Dead links nobody has asked for in 90 days.
Schedule::command('seo:prune-not-found')->weekly()->timezone('Africa/Cairo');

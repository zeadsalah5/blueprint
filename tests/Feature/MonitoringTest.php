<?php

declare(strict_types=1);

use App\Listeners\CheckHealth;
use App\Support\ErrorAlert;
use Finishing\Core\Actions\RunBackup;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\get;

it('is healthy when the page works and nothing else is watched', function (): void {
    get('/up')->assertOk();
});

it('fails the uptime check when the cron or the backup has stopped', function (): void {
    config(['monitoring.check_jobs' => true, 'app.debug' => false]);
    get('/up')->assertStatus(500);

    Cache::forever(CheckHealth::HEARTBEAT, now()->getTimestamp());
    get('/up')->assertStatus(500);

    Cache::forever(RunBackup::LAST_RUN, now()->subHours(20)->getTimestamp());
    get('/up')->assertOk();

    Cache::forever(CheckHealth::HEARTBEAT, now()->subMinutes(20)->getTimestamp());
    get('/up')->assertStatus(500);
});

it('mails about an error once, without what it said', function (): void {
    config(['monitoring.alert_email' => 'owner@example.test']);
    $error = new RuntimeException('call 01012345678');

    ErrorAlert::send($error);
    ErrorAlert::send($error);

    $sent = Mail::mailer('array')->getSymfonyTransport()->messages();
    expect($sent)->toHaveCount(1)
        ->and($sent[0]->toString())->toContain('RuntimeException')->not->toContain('01012345678');
});

it('mails nobody when no address is set', function (): void {
    ErrorAlert::send(new RuntimeException('x'));

    expect(Mail::mailer('array')->getSymfonyTransport()->messages())->toBeEmpty();
});

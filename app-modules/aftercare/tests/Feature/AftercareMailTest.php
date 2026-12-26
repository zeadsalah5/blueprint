<?php

declare(strict_types=1);

use Finishing\Aftercare\Actions\SendMaintenanceReminders;
use Finishing\Aftercare\Actions\SendReviewRequests;
use Finishing\Aftercare\Actions\SwitchAftercare;
use Finishing\Aftercare\Enums\AftercareFeature;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Settings\AftercareSettings;
use Finishing\Aftercare\Tests\Support;
use Finishing\Notifications\Actions\SetPreference;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Enums\MessageTopic;
use Finishing\Notifications\Models\NotificationPreference;
use Finishing\Notifications\Tests\Support as Messages;
use Finishing\Projects\Actions\ChangeProjectStatus;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Tests\Support as Projects;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Projects::fakes();
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.test', 'mail.from.address' => 'office@example.test']);
    travelTo('2026-01-15 08:00:00');
});

function reviewsOn(): void
{
    app(AftercareSettings::class)->fill(['review_url' => 'https://g.page/r/abc/review', 'review_after_days' => 3])->save();
    app(SwitchAftercare::class)->handle(AftercareFeature::ReviewRequests, true);
}

function dueCheck(): void
{
    app(AftercareSettings::class)->fill(['checks' => [['key' => 'k1', 'name' => 'فحص العزل', 'months' => 6]]])->save();
    Support::open();
}

it('asks for a review once, however often it runs or the project is handed over', function (): void {
    reviewsOn();
    $project = Support::handedOver();
    $ask = fn (): int => app(SendReviewRequests::class)->handle();

    travelTo('2026-01-17 08:00:00');
    expect($ask())->toBe(0);
    travelTo('2026-01-18 08:00:00');
    expect($ask())->toBe(1)->and($ask())->toBe(0);
    expect(Artisan::call('aftercare:send-review-requests'))->toBe(0);

    app(ChangeProjectStatus::class)->handle($project, ProjectStatus::Active);
    app(ChangeProjectStatus::class)->handle($project, ProjectStatus::Completed);
    travelTo('2026-01-25 08:00:00');
    expect($ask())->toBe(0);
    $mail = Messages::mail(MessageKind::ReviewInvitation);
    expect($mail->hasTo((string) $project->customer->email))->toBeTrue()->and($mail->render())->toContain('https://g.page/r/abc/review');
});

it('asks nobody whose project reopened, ended long ago, or while it is off', function (): void {
    $project = Support::handedOver();
    travelTo('2026-01-18 08:00:00');
    expect(app(SendReviewRequests::class)->handle())->toBe(0);

    reviewsOn();
    app(ChangeProjectStatus::class)->handle($project, ProjectStatus::Active);
    expect(app(SendReviewRequests::class)->handle())->toBe(0);

    app(ChangeProjectStatus::class)->handle($project, ProjectStatus::Completed);
    travelTo('2026-02-20 08:00:00');
    expect(app(SendReviewRequests::class)->handle())->toBe(0);
});

it('cannot ask for reviews without a link', function (): void {
    expect(fn () => app(SwitchAftercare::class)->handle(AftercareFeature::ReviewRequests, true))->toThrow(AftercareRefused::class);
});

it('suggests a check once a round, and not one long past', function (): void {
    dueCheck();
    $project = Support::handedOver();
    $remind = fn (): int => app(SendMaintenanceReminders::class)->handle();

    travelTo('2026-07-14 08:00:00');
    expect($remind())->toBe(0);
    travelTo('2026-07-15 08:00:00');
    expect($remind())->toBe(1)->and($remind())->toBe(0);
    travelTo('2027-01-15 08:00:00');
    expect($remind())->toBe(1);
    // Two months late.
    travelTo('2027-09-20 08:00:00');
    expect($remind())->toBe(0);
    $mail = Messages::mails(MessageKind::CheckDue)->firstOrFail();
    expect($mail->hasTo((string) $project->customer->email))->toBeTrue()
        ->and($mail->render())->toContain('فحص العزل', 'topic=checks');
});

it('sends no reminder while this is closed', function (): void {
    dueCheck();
    app(SwitchAftercare::class)->handle(AftercareFeature::Aftercare, false);
    Support::handedOver();
    travelTo('2026-07-15 08:00:00');

    expect(Artisan::call('aftercare:send-maintenance-reminders'))->toBe(0);
    expect(Messages::aboutProjects())->toBeEmpty();
});

it('stops when the customer says so, and not when a mail scanner opens the link', function (): void {
    dueCheck();
    $project = Support::handedOver();
    $link = URL::signedRoute('ar.stop-reminders', ['customer' => $project->customer->ulid]);

    get('/reminders/'.$project->customer->ulid.'/stop')->assertForbidden();
    get($link)->assertOk()->assertSee(__('aftercare.stop.button'));
    expect(NotificationPreference::count())->toBe(0);
    post($link)->assertOk()->assertSee(__('aftercare.stop.done'));
    app(SetPreference::class)->handle($project->customer, MessageTopic::Checks, false);
    expect(NotificationPreference::count())->toBe(1);

    travelTo('2026-07-15 08:00:00');
    app(SendMaintenanceReminders::class)->handle();
    expect(Messages::mails(MessageKind::CheckDue))->toBeEmpty();
});

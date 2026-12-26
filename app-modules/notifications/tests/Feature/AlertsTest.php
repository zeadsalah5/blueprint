<?php

declare(strict_types=1);

use Finishing\Core\Enums\PanelFeature;
use Finishing\Crm\Actions\SubmitLead;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Notifications\Actions\SwitchCustomerMessages;
use Finishing\Notifications\Contracts\CustomerMessages;
use Finishing\Notifications\Data\OutgoingMessage;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Tests\Support;
use Finishing\Projects\Actions\SendSiteReportDigests;
use Finishing\Projects\Models\DailyReport;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Tests\Support as Projects;
use Finishing\Sales\Actions\RecordQuotationView;
use Finishing\Sales\Tests\Support as Sales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;

use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(fn () => Projects::fakes());

function asking(?string $email = 'mona@example.test', LeadSource $source = LeadSource::Quote): Lead
{
    return app(SubmitLead::class)->handle(new LeadSubmission(name: 'منى <b>', phone: '01012345678', source: $source, email: $email, consented: true));
}

/** @return list<string> */
function bell(User $user): array
{
    return array_values($user->notifications()->get()->map(static fn (DatabaseNotification $row): string => (string) data_get($row->getAttribute('data'), 'title'))->all());
}

function reported(Project $project): DailyReport
{
    return DailyReport::query()->create([
        'client_id' => (string) Str::uuid(), 'project_id' => $project->id, 'user_id' => Projects::supervisor($project)->id,
        'day' => now('Africa/Cairo')->toDateString(), 'note' => 'شغل', 'reported_at' => now(),
    ]);
}

it('answers the person who asked, once the owner switches it on', function (): void {
    asking();
    expect(Support::mails())->toBeEmpty();

    app(SwitchCustomerMessages::class)->handle(true);
    $lead = asking();
    asking(null);
    // The calculator sends its own, with the figures. Staff are on the phone already.
    asking(source: LeadSource::Calculator);
    asking(source: LeadSource::Phone);
    $mail = Support::mail(MessageKind::LeadReceived);
    expect($mail->hasTo('mona@example.test'))->toBeTrue()->and($mail->render())->toContain($lead->reference);
});

it('keeps the lead when answering it breaks', function (): void {
    app(SwitchCustomerMessages::class)->handle(true);
    app()->bind(CustomerMessages::class, static fn () => new class implements CustomerMessages
    {
        public function send(OutgoingMessage $message): bool
        {
            throw new RuntimeException('broken');
        }
    });

    expect(asking()->exists)->toBeTrue();
});

it('tells the agent the first time a quotation is opened, and not again', function (): void {
    $agent = Projects::staff(StaffRole::SalesAgent);
    $quotation = Sales::sent();
    Lead::query()->whereKey($quotation->lead_id)->update(['assigned_to' => $agent->id]);
    $version = $quotation->sentVersion() ?? throw new RuntimeException;

    foreach (['WhatsApp/2.23', 'Mozilla/5.0', 'Mozilla/5.0'] as $browser) {
        app(RecordQuotationView::class)->handle($version, $browser);
    }

    expect(bell($agent))->toHaveCount(1)->and(bell($agent)[0])->toContain('فتح عرض السعر');
});

it('sends one message an evening however many reports came in', function (): void {
    Support::realMailer();
    travelTo('2026-05-04 16:00:00');
    $project = Projects::started();
    $digest = fn (): int => app(SendSiteReportDigests::class)->handle();
    reported($project);
    // Off, then on but with the portal closed.
    expect($digest())->toBe(0);
    app(SwitchCustomerMessages::class)->handle(true);
    expect($digest())->toBe(0);

    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
    expect($digest())->toBe(1)->and($digest())->toBe(0);
    expect(Support::mail(MessageKind::SiteReport)->hasTo((string) $project->customer->email))->toBeTrue();

    // Late, from a phone that had no signal: it goes tomorrow.
    travelTo('2026-05-04 18:00:00');
    reported($project->refresh());
    expect($digest())->toBe(0);
    travelTo('2026-05-05 16:00:00');
    expect(Artisan::call('projects:send-report-digests'))->toBe(0);
    expect(Support::mails(MessageKind::SiteReport))->toHaveCount(2);

    reported($project);
    travelTo('2026-05-09 16:00:00');
    expect($digest())->toBe(0);
});

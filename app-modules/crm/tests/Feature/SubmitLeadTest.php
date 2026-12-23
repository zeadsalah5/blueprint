<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\Service;
use Finishing\Crm\Actions\AssignLead;
use Finishing\Crm\Actions\SubmitLead;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Events\LeadReceived;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Support\LeadReference;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

/**
 * A submission with only what every form must collect.
 *
 * @param  array<string, mixed>  $overrides
 */
function submission(array $overrides = []): LeadSubmission
{
    return LeadSubmission::from(array_merge([
        'name' => 'سيد التجريبي',
        'phone' => '01012345678',
        'source' => LeadSource::Quote,
        'consented' => true,
    ], $overrides));
}

/** An agent who covers one area. */
function agentCovering(int $areaId): User
{
    $agent = User::factory()->create();

    DB::table('area_sales_agent')->insert([
        'area_id' => $areaId,
        'user_id' => $agent->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $agent;
}

it('creates a lead with a reference, a status and the details given', function (): void {
    $lead = app(SubmitLead::class)->handle(submission());

    expect($lead->exists)->toBeTrue()
        ->and($lead->reference)->toStartWith('L-')
        ->and($lead->status)->toBe(LeadStatus::New)
        ->and($lead->source)->toBe(LeadSource::Quote)
        ->and($lead->name)->toBe('سيد التجريبي')
        ->and($lead->phone)->toBe('01012345678');
});

it('stores one canonical phone however the visitor typed it', function (): void {
    foreach (['+20 101 234 5678', '0020 1012345678', '010-1234-5678', '٠١٠١٢٣٤٥٦٧٨'] as $typed) {
        $lead = app(SubmitLead::class)->handle(submission(['phone' => $typed]));

        // Otherwise the same person reaches the pipeline as four leads.
        expect($lead->phone)->toBe('01012345678');
    }
});

it('does not treat a repeated number as a separate WhatsApp number', function (): void {
    $lead = app(SubmitLead::class)->handle(submission([
        'phone' => '01012345678',
        'whatsapp' => '+201012345678',
    ]));

    expect($lead->whatsapp)->toBeNull()
        ->and($lead->whatsappNumber())->toBe('01012345678');

    $separate = app(SubmitLead::class)->handle(submission([
        'phone' => '01012345678',
        'whatsapp' => '01299998888',
    ]));

    expect($separate->whatsapp)->toBe('01299998888');
});

it('records consent against the policy version, and only when it was given', function (): void {
    $given = app(SubmitLead::class)->handle(submission(), consentIp: '197.0.0.1');

    expect($given->hasConsent())->toBeTrue()
        ->and($given->consent_policy_version)->not->toBeNull()
        ->and($given->consent_ip)->toBe('197.0.0.1');

    $withheld = app(SubmitLead::class)->handle(submission(['consented' => false]));

    expect($withheld->hasConsent())->toBeFalse()
        ->and($withheld->consent_policy_version)->toBeNull();
});

it('fires lead.received only after the row is committed', function (): void {
    Event::fake([LeadReceived::class]);

    $lead = app(SubmitLead::class)->handle(submission());

    Event::assertDispatched(LeadReceived::class, function (LeadReceived $event) use ($lead): bool {
        // The row the listener will go looking for must already be readable,
        // which is the whole reason the dispatch is outside the transaction.
        expect(Lead::query()->whereKey($event->leadId)->exists())->toBeTrue();

        return $event->leadId === $lead->id
            && $event->reference === $lead->reference
            && $event->source === LeadSource::Quote->value
            && $event->selfService === true;
    });
});

it('writes an activity-log entry naming the event', function (): void {
    $lead = app(SubmitLead::class)->handle(submission());

    $logged = DB::table('activity_log')
        ->where('subject_type', $lead->getMorphClass())
        ->where('subject_id', $lead->id)
        ->where('event', 'lead.received')
        ->exists();

    expect($logged)->toBeTrue();
});

it('issues no reference when the submission rolls back', function (): void {
    $before = Lead::withTrashed()->count();

    // A service id that does not exist trips the foreign key, so the whole
    // transaction unwinds — and must take the reference with it.
    try {
        app(SubmitLead::class)->handle(submission(['serviceId' => 99999]));
    } catch (Throwable) {
        // expected
    }

    expect(Lead::withTrashed()->count())->toBe($before);

    // The next real submission takes the number that was never issued.
    $lead = app(SubmitLead::class)->handle(submission());
    expect($lead->reference)->toBe(LeadReference::format((int) now()->format('Y'), 1));
});

it('numbers references within the year and never reuses a deleted one', function (): void {
    $first = app(SubmitLead::class)->handle(submission());
    $second = app(SubmitLead::class)->handle(submission());

    expect($first->reference)->toBe(LeadReference::format((int) now()->format('Y'), 1))
        ->and($second->reference)->toBe(LeadReference::format((int) now()->format('Y'), 2));

    $second->delete();

    // A deleted lead still holds its number: two enquiries answering to one
    // reference would make every support call ambiguous.
    $third = app(SubmitLead::class)->handle(submission());
    expect($third->reference)->toBe(LeadReference::format((int) now()->format('Y'), 3));
});

it('assigns the lead to an agent covering its area', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'maadi']);
    $agent = agentCovering($area->id);

    $lead = app(SubmitLead::class)->handle(submission(['areaId' => $area->id]));

    expect($lead->assigned_to)->toBe($agent->id);
});

it('leaves a lead unassigned when nobody covers its area', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'new-capital']);

    $lead = app(SubmitLead::class)->handle(submission(['areaId' => $area->id]));

    // Deliberate: "we have no agent here" is a fact the sales manager needs,
    // and handing it to whoever is first in the users table would hide it.
    expect($lead->assigned_to)->toBeNull();
});

it('leaves a lead with no area unassigned rather than assigning at random', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'dokki']);
    agentCovering($area->id);

    $lead = app(SubmitLead::class)->handle(submission(['areaId' => null]));

    expect($lead->assigned_to)->toBeNull();
});

it('gives the next lead to whoever has waited longest', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'nasr-city']);
    $first = agentCovering($area->id);
    $second = agentCovering($area->id);

    // Nobody has anything, so an unassigned agent goes first.
    $one = app(SubmitLead::class)->handle(submission(['areaId' => $area->id]));
    $two = app(SubmitLead::class)->handle(submission(['areaId' => $area->id]));

    expect([$one->assigned_to, $two->assigned_to])
        ->toEqualCanonicalizing([$first->id, $second->id]);

    // Now both have one, so the rotation comes back round to the earlier of
    // the two rather than piling up on one agent.
    $three = app(SubmitLead::class)->handle(submission(['areaId' => $area->id]));

    expect($three->assigned_to)->toBe($one->assigned_to);
});

it('skips an agent who is no longer active', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'haram']);

    $gone = agentCovering($area->id);
    $here = agentCovering($area->id);

    $gone->update(['is_active' => false]);

    foreach (range(1, 3) as $ignored) {
        $lead = app(SubmitLead::class)->handle(submission(['areaId' => $area->id]));
        expect($lead->assigned_to)->toBe($here->id);
    }
});

it('reports no agent for an area with none, without touching a lead', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'obour']);

    expect(app(AssignLead::class)->nextAgentFor($area->id))->toBeNull();
});

it('keeps the service and area the visitor chose', function (): void {
    $service = Service::factory()->published()->create(['slug' => 'apartment-finishing']);
    $area = Area::factory()->active()->create(['slug' => 'rehab']);

    $lead = app(SubmitLead::class)->handle(submission([
        'serviceId' => $service->id,
        'areaId' => $area->id,
        'areaNote' => '  ',
        'details' => '  شقة 160 متر  ',
    ]));

    expect($lead->service_id)->toBe($service->id)
        ->and($lead->area_id)->toBe($area->id)
        // Whitespace-only optional text is nothing, not an empty string.
        ->and($lead->area_note)->toBeNull()
        ->and($lead->details)->toBe('شقة 160 متر');
});

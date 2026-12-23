<?php

declare(strict_types=1);

use Finishing\Catalog\Models\Area;
use Finishing\Core\Contracts\FileScanner;
use Finishing\Core\Contracts\FileScanResult;
use Finishing\Core\ValueObjects\Money;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\EngineerSlot;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Models\LeadNote;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('gives every lead a ulid and keeps the contact details it was given', function (): void {
    $lead = Lead::factory()->create([
        'name' => 'سيد التجريبي',
        'phone' => '01012345678',
    ]);

    expect($lead->ulid)->not->toBeEmpty()
        ->and($lead->name)->toBe('سيد التجريبي')
        ->and($lead->phone)->toBe('01012345678')
        ->and($lead->status)->toBe(LeadStatus::New)
        ->and($lead->source)->toBe(LeadSource::Quote);
});

it('stores a budget as integer piasters, never a float', function (): void {
    $lead = Lead::factory()->create([
        'budget_min' => 200_000_00,
        'budget_max' => 500_000_00,
    ]);

    expect($lead->refresh()->budget_min)->toBeInstanceOf(Money::class)
        ->and($lead->budget_min?->piasters)->toBe(200_000_00)
        ->and($lead->budget_max?->piasters)->toBe(500_000_00);
});

it('lets the same person ask twice', function (): void {
    Lead::factory()->create(['phone' => '01099999999']);

    // The phone is indexed but not unique: deciding whether two enquiries are
    // the same job is a judgement a human makes, not a constraint.
    Lead::factory()->create(['phone' => '01099999999']);

    expect(Lead::query()->where('phone', '01099999999')->count())->toBe(2);
});

it('knows which statuses are still open', function (): void {
    expect(LeadStatus::New->isClosed())->toBeFalse()
        ->and(LeadStatus::Won->isClosed())->toBeTrue()
        ->and(LeadStatus::Lost->isClosed())->toBeTrue();

    // Only a loss has to be explained.
    expect(LeadStatus::Lost->requiresReason())->toBeTrue()
        ->and(LeadStatus::Won->requiresReason())->toBeFalse();

    expect(LeadStatus::open())->not->toContain(LeadStatus::Won)
        ->and(LeadStatus::open())->not->toContain(LeadStatus::Lost);
});

it('scopes to the open pipeline and to one agent', function (): void {
    $agent = User::factory()->create();

    Lead::factory()->create();
    Lead::factory()->status(LeadStatus::Won)->create();
    Lead::factory()->assignedTo($agent->id)->create();

    expect(Lead::query()->open()->count())->toBe(2)
        ->and(Lead::query()->assignedTo($agent->id)->count())->toBe(1);
});

it('separates the form that produced a lead from the channel that sent it', function (): void {
    $lead = Lead::factory()->source(LeadSource::Whatsapp)->fromCampaign()->create();

    // Two different questions, two different columns: the visitor used the
    // WhatsApp button, but Google is what brought them.
    expect($lead->source)->toBe(LeadSource::Whatsapp)
        ->and($lead->utm_source)->toBe('google')
        ->and($lead->first_touch_source)->toBe('google');

    // And only a visitor's own submission carries attribution worth trusting.
    expect(LeadSource::Quote->isSelfService())->toBeTrue()
        ->and(LeadSource::Manual->isSelfService())->toBeFalse();
});

it('records consent with the policy version it was given against', function (): void {
    $lead = Lead::factory()->create();

    expect($lead->hasConsent())->toBeTrue()
        ->and($lead->consent_policy_version)->toBe('2026-12-23');

    // "They agreed" is worth nothing without "to what".
    expect(Lead::factory()->withoutConsent()->create()->hasConsent())->toBeFalse();
});

it('falls back to the phone when no separate WhatsApp number was given', function (): void {
    $lead = Lead::factory()->create(['phone' => '01011112222', 'whatsapp' => null]);
    expect($lead->whatsappNumber())->toBe('01011112222');

    $separate = Lead::factory()->create(['phone' => '01011112222', 'whatsapp' => '01233334444']);
    expect($separate->whatsappNumber())->toBe('01233334444');
});

it('keeps notes beside the lead and survives the staff member who wrote them', function (): void {
    $author = User::factory()->create();
    $lead = Lead::factory()->create();

    $note = LeadNote::factory()->create([
        'lead_id' => $lead->id,
        'user_id' => $author->id,
    ]);

    expect($lead->notes()->count())->toBe(1)
        ->and($note->author?->id)->toBe($author->id);

    // A staff member who leaves is soft-deleted, so the database's
    // `nullOnDelete` never fires and the note keeps pointing at them. That is
    // the behaviour we want: the note still records who wrote it, and the
    // account can be restored.
    $author->delete();

    expect($note->refresh()->user_id)->toBe($author->id)
        ->and($lead->notes()->count())->toBe(1)
        // The relation itself resolves to null while the user is trashed, so
        // the timeline must tolerate an author it cannot name.
        ->and($note->author)->toBeNull();

    // Only erasing the account for good releases the column.
    $author->forceDelete();

    expect($note->refresh()->user_id)->toBeNull()
        ->and($lead->notes()->count())->toBe(1);
});

it('offers only slots that are free and still in the future', function (): void {
    $lead = Lead::factory()->create();

    EngineerSlot::factory()->create();
    EngineerSlot::factory()->past()->create();
    EngineerSlot::factory()->bookedBy($lead->id)->create();

    expect(EngineerSlot::query()->bookable()->count())->toBe(1);
});

it('offers an area both its own slots and the ones open to everywhere', function (): void {
    $area = Area::factory()->active()->create(['slug' => 'maadi']);
    $other = Area::factory()->active()->create(['slug' => 'dokki']);

    EngineerSlot::factory()->forArea($area->id)->create();
    EngineerSlot::factory()->forArea($other->id)->create();
    EngineerSlot::factory()->create(); // anywhere

    expect(EngineerSlot::query()->bookable()->forArea($area->id)->count())->toBe(2);
});

it('treats an unscanned file as unchecked, never as clean', function (): void {
    $scanner = app(FileScanner::class);

    // This host cannot run a scanner at all, and the driver says so rather
    // than reporting success for a file nobody read.
    expect($scanner->isAvailable())->toBeFalse()
        ->and($scanner->scan(__FILE__))->toBe(FileScanResult::Unchecked);

    expect(FileScanResult::Unchecked->wasScanned())->toBeFalse()
        ->and(FileScanResult::Clean->wasScanned())->toBeTrue();

    // Unchecked may still be stored — the validation rules are what the
    // decision rests on — but an infected file never is.
    expect(FileScanResult::Unchecked->isSafeToKeep())->toBeTrue()
        ->and(FileScanResult::Clean->isSafeToKeep())->toBeTrue()
        ->and(FileScanResult::Infected->isSafeToKeep())->toBeFalse();
});

it('ships with uploads switched off, because nothing here can scan them', function (): void {
    $settings = app(QuoteFormSettings::class);

    expect($settings->uploads_enabled)->toBeFalse()
        ->and($settings->upload_extensions)->toBe(['jpg', 'jpeg', 'png', 'webp'])
        ->and($settings->upload_max_kb)->toBeLessThanOrEqual(5120);

    // Budget bands are stored as ascending lower bounds in piasters, so a
    // gap or an overlap between two bands cannot be expressed at all.
    $bands = $settings->budget_bands;

    expect($bands)->not->toBeEmpty()
        ->and($bands)->toBe(array_values($bands))
        ->and($bands[0])->toBe(0);

    $sorted = $bands;
    sort($sorted);
    expect($bands)->toBe($sorted)
        ->and($bands)->toBe(array_unique($bands));
});

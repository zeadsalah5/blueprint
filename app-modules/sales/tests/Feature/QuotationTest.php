<?php

declare(strict_types=1);

use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Finishing\Sales\Actions\AcceptQuotation;
use Finishing\Sales\Actions\CalculateQuotationTotal;
use Finishing\Sales\Actions\CreateQuotation;
use Finishing\Sales\Actions\RecordQuotationView;
use Finishing\Sales\Actions\RejectQuotation;
use Finishing\Sales\Actions\RequestQuotationChanges;
use Finishing\Sales\Actions\ReviseQuotation;
use Finishing\Sales\Actions\SaveQuotationDraft;
use Finishing\Sales\Actions\SendQuotation;
use Finishing\Sales\Actions\TrackQuotationTime;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Enums\QuotationStatus;
use Finishing\Sales\Events\QuotationAnswered;
use Finishing\Sales\Events\QuotationSent;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Models\QuotationResponse;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Settings\SalesSettings;
use Finishing\Sales\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

function sentVersion(Quotation $quotation): QuotationVersion
{
    return $quotation->sentVersion() ?? throw new RuntimeException('Nothing was sent.');
}

/** @return array<string, string> the marble, chosen for the flooring */
function marble(QuotationVersion $version): array
{
    $item = $version->sections()->firstOrFail()->items()->firstOrFail();

    return [$item->ulid => $item->options()->where('name', 'رخام')->firstOrFail()->ulid];
}

function refusal(Closure $call): ?QuotationProblem
{
    try {
        $call();
    } catch (QuotationRefused $refused) {
        return $refused->problem;
    }

    return null;
}

it('adds up quantities, materials and tax to the piaster', function (): void {
    $quotation = Support::draft();
    $draft = $quotation->draft() ?? throw new RuntimeException;

    // 20.5 x 300 + 4,000
    expect($draft->total)->toBe(1_015_000)->and($draft->tax)->toBe(0);

    // 20.5 x 1,250.50 = 25,635.25
    $totals = app(CalculateQuotationTotal::class)->handle($draft, marble($draft));
    expect($totals->subtotal)->toBe(2_963_525)
        ->and(array_values($totals->sections))->toBe([2_563_525, 400_000])
        ->and(CalculateQuotationTotal::line(333, 1_500))->toBe(500);

    $settings = app(SalesSettings::class);
    $settings->tax_rate = 1_400;
    $settings->save();

    $saved = app(SaveQuotationDraft::class)->handle($quotation, Support::sections(), 'a@example.test');
    expect($saved->tax)->toBe(142_100)->and($saved->total)->toBe(1_157_100);
});

it('is opened for a lead with a visit, and for no other', function (): void {
    $early = Lead::factory()->create();
    expect(refusal(fn () => app(CreateQuotation::class)->handle($early->id)))->toBe(QuotationProblem::NotVisited)
        ->and(refusal(fn () => app(CreateQuotation::class)->handle(999_999)))->toBe(QuotationProblem::NotVisited);

    $first = Support::draft();
    $second = Support::draft();
    expect($first->reference)->toMatch('/^Q-\d\d-\d{5}$/')
        ->and($first->reference === $second->reference)->toBeFalse()
        ->and($first->status)->toBe(QuotationStatus::Draft);
});

it('sends a complete quotation once and moves the lead on', function (): void {
    Event::fake([QuotationSent::class]);
    travelTo('2026-12-26 10:00:00');

    $draft = Support::draft();
    $send = fn () => app(SendQuotation::class)->handle($draft);
    expect(refusal($send))->toBe(QuotationProblem::NotPublished);

    Support::publish();
    $version = $send();

    // Fourteen days, to the end of that day in Cairo.
    expect($version->expires_at?->toDateTimeString())->toBe('2027-01-09 21:59:59')
        ->and($draft->refresh()->status)->toBe(QuotationStatus::Sent)
        ->and(Lead::query()->findOrFail($draft->lead_id)->status)->toBe(LeadStatus::Quoted)
        ->and(refusal($send))->toBe(QuotationProblem::NoDraft);

    Event::assertDispatchedTimes(QuotationSent::class, 1);
});

it('will not send without an email, an item or a price', function (): void {
    Support::publish();
    $send = fn (Quotation $quotation) => refusal(fn () => app(SendQuotation::class)->handle($quotation));

    expect($send(Support::draft(email: null)))->toBe(QuotationProblem::EmailMissing);

    $quotation = Support::draft();
    app(SaveQuotationDraft::class)->handle($quotation, [], 'a@example.test');
    expect($send($quotation))->toBe(QuotationProblem::Empty);

    $sections = Support::sections();
    $sections[0]->items[0]->options[1]->unitPrice = 0;
    app(SaveQuotationDraft::class)->handle($quotation, $sections, 'a@example.test');
    expect($send($quotation))->toBe(QuotationProblem::Unpriced)
        ->and($quotation->refresh()->status)->toBe(QuotationStatus::Draft);
});

it('never lets a sent version be rewritten', function (): void {
    $version = sentVersion(Support::sent());
    $section = $version->sections()->firstOrFail();
    $item = $section->items()->firstOrFail();
    $option = $item->options()->firstOrFail();

    foreach ([
        fn () => $version->update(['total' => 1]),
        fn () => $version->delete(),
        fn () => $section->update(['name' => 'x']),
        fn () => $item->update(['quantity_milli' => 1]),
        fn () => $option->update(['unit_price' => 1]),
        fn () => $option->delete(),
        fn () => $version->sections()->create(['name' => 'extra']),
    ] as $write) {
        expect($write)->toThrow(LogicException::class);
    }
});

it('keeps the sent version in force until the next one is sent', function (): void {
    $quotation = Support::sent();
    $first = sentVersion($quotation);

    $draft = app(ReviseQuotation::class)->handle($quotation);
    expect($draft->number)->toBe(2)->and($draft->total)->toBe($first->total)
        ->and(app(CalculateQuotationTotal::class)->handle($draft)->total)->toBe($first->total)
        ->and($draft->sections()->count())->toBe(2)
        ->and(refusal(fn () => app(ReviseQuotation::class)->handle($quotation)))->toBe(QuotationProblem::HasDraft)
        ->and(sentVersion($quotation)->is($first))->toBeTrue();

    app(SendQuotation::class)->handle($quotation);

    expect(sentVersion($quotation)->number)->toBe(2)
        ->and($first->refresh()->sections()->count())->toBe(2)
        ->and(refusal(fn () => app(AcceptQuotation::class)->handle($first)))->toBe(QuotationProblem::Superseded);
});

it('accepts once, on the materials chosen, and leaves the lead quoted', function (): void {
    Event::fake([QuotationAnswered::class]);
    $quotation = Support::sent();
    $version = sentVersion($quotation);

    $response = app(AcceptQuotation::class)->handle($version, marble($version), '10.0.0.1');

    expect($response->total)->toBe(2_963_525)
        ->and($response->refresh()->choiceMap())->toHaveCount(2)->toMatchArray(marble($version))
        ->and($quotation->refresh()->status)->toBe(QuotationStatus::Accepted)
        ->and(Lead::query()->findOrFail($quotation->lead_id)->status)->toBe(LeadStatus::Quoted);

    expect(refusal(fn () => app(AcceptQuotation::class)->handle($version)))->toBe(QuotationProblem::Answered)
        ->and(refusal(fn () => app(RejectQuotation::class)->handle($version, 'غالي')))->toBe(QuotationProblem::Answered)
        ->and(refusal(fn () => app(ReviseQuotation::class)->handle($quotation)))->toBeNull()
        ->and(QuotationResponse::query()->count())->toBe(1);

    Event::assertDispatchedTimes(QuotationAnswered::class, 1);
});

it('refuses a choice that is not in the offer', function (): void {
    $version = sentVersion(Support::sent());
    $other = sentVersion(Support::sent());
    $item = array_key_first(marble($version));

    expect(refusal(fn () => app(AcceptQuotation::class)->handle($version, [$item => array_values(marble($other))[0]])))->toBe(QuotationProblem::UnknownChoice)
        ->and(refusal(fn () => app(AcceptQuotation::class)->handle($version, ['nothing' => 'x'])))->toBe(QuotationProblem::UnknownChoice);
});

it('takes a request for changes, and may still be accepted as it was', function (): void {
    $quotation = Support::sent();
    $version = sentVersion($quotation);

    expect(refusal(fn () => app(RequestQuotationChanges::class)->handle($version, '  ')))->toBe(QuotationProblem::ReasonMissing);

    app(RequestQuotationChanges::class)->handle($version, 'عايز دهان أرخص');
    expect($quotation->refresh()->status)->toBe(QuotationStatus::ChangesRequested);

    app(AcceptQuotation::class)->handle($version);
    expect($quotation->refresh()->status)->toBe(QuotationStatus::Accepted);
});

it('keeps the reason for a refusal without calling the lead lost, and may be offered again', function (): void {
    $quotation = Support::sent();

    app(RejectQuotation::class)->handle(sentVersion($quotation), 'السعر أعلى من الميزانية');
    expect($quotation->refresh()->status)->toBe(QuotationStatus::Rejected)
        ->and(sentVersion($quotation)->response?->message)->toBe('السعر أعلى من الميزانية')
        ->and(Lead::query()->findOrFail($quotation->lead_id)->status)->toBe(LeadStatus::Quoted);

    app(ReviseQuotation::class)->handle($quotation);
    app(SendQuotation::class)->handle($quotation);
    expect($quotation->refresh()->status)->toBe(QuotationStatus::Sent);
});

it('cannot be accepted after it expires', function (): void {
    $version = sentVersion(Support::sent());
    travelTo(now()->addDays(16));

    expect(refusal(fn () => app(AcceptQuotation::class)->handle($version)))->toBe(QuotationProblem::Expired);
});

it('counts people and not link previews, and only ever adds time', function (): void {
    $version = sentVersion(Support::sent());

    expect(app(RecordQuotationView::class)->handle($version, 'WhatsApp/2.23'))->toBeNull();
    $view = app(RecordQuotationView::class)->handle($version, 'Mozilla/5.0') ?? throw new RuntimeException;

    foreach ([40 => 40, 20 => 40, 999_999 => 7200, -5 => 7200] as $reported => $kept) {
        app(TrackQuotationTime::class)->handle($view, $reported);
        expect($view->refresh()->seconds)->toBe($kept);
    }
});

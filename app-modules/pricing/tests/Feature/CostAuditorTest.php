<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Pricing\Actions\CalculateQuoteAudit;
use Finishing\Pricing\Actions\DetectQuoteRisk;
use Finishing\Pricing\Actions\PublishCostAuditor;
use Finishing\Pricing\Actions\RenderQuoteAuditPdf;
use Finishing\Pricing\Actions\SaveQuoteAudit;
use Finishing\Pricing\Actions\UpdateAuditorRates;
use Finishing\Pricing\Data\QuoteAuditInput;
use Finishing\Pricing\Data\QuoteAuditResult;
use Finishing\Pricing\Enums\AuditTier;
use Finishing\Pricing\Enums\LeadTier;
use Finishing\Pricing\Enums\QuoteRisk;
use Finishing\Pricing\Enums\UnitState;
use Finishing\Pricing\Events\QuoteAuditSaved;
use Finishing\Pricing\Events\QuoteAuditWhatsappClicked;
use Finishing\Pricing\Filament\Pages\AuditorRatesPage;
use Finishing\Pricing\Filament\Resources\Pages\ListQuoteAudits;
use Finishing\Pricing\Livewire\CostAuditor;
use Finishing\Pricing\Models\QuoteAudit;
use Finishing\Pricing\Settings\AuditorSettings;
use Finishing\Pricing\Support\AuditorRateBook;
use Finishing\Pricing\Support\AuditorRates;
use Finishing\Pricing\Support\AuditorVisibility;
use Finishing\Pricing\Support\AuditWhatsappLink;
use Finishing\Pricing\Support\PriceBook;
use Finishing\Seo\Actions\AllowIndexing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\flushSession;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();

    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

function auditInput(
    UnitState $state = UnitState::RedBrick,
    AuditTier $tier = AuditTier::SuperLux,
    int $area = 150,
    int $ac = 3,
    bool $elevator = true,
    bool $aluminum = true,
    ?int $quote = null,
): QuoteAuditInput {
    return new QuoteAuditInput($area, $state, $tier, bathrooms: 2, rooms: 3, acUnits: $ac, hasElevator: $elevator, needsAluminum: $aluminum, competitorQuote: $quote);
}

function audit(QuoteAuditInput $input): QuoteAuditResult
{
    return app(CalculateQuoteAudit::class)->handle($input);
}

/**
 * @param  array<int, array{key: string, amount: int}>  $lines
 * @return array<string, int> whole pounds by item
 */
function pounds(array $lines): array
{
    return array_map(static fn (int $piasters): int => intdiv($piasters, 100), array_column($lines, 'amount', 'key'));
}

function publishAuditor(): void
{
    $company = app(CompanySettings::class);
    $company->whatsapp = '01000000000';
    $company->save();

    app(PublishCostAuditor::class)->handle(true);
}

/* ------------------------------------------------------------------ the engine */

it('matches the specification\'s worked example', function (): void {
    $result = audit(auditInput());

    expect($result->direct)->toBe(669_500_00)
        ->and($result->costPlus)->toBe(769_925_00)
        ->and($result->package)->toBe(816_790_00)
        ->and($result->hiddenTotal)->toBe(189_500_00)
        ->and($result->savings)->toBe(46_865_00)
        ->and($result->trueCostPlus)->toBe(959_425_00)
        ->and($result->truePackage)->toBe(1_006_290_00)
        ->and($result->costPlusMin)->toBe(692_933_00)
        ->and($result->costPlusMax)->toBe(846_918_00)
        ->and($result->costPlusPerSqm)->toBe(5_133_00)
        ->and($result->packagePerSqm)->toBe(5_445_00);
})->group('acceptance');

it('prices each main item for each condition', function (UnitState $state, array $expected, int $direct): void {
    $result = audit(auditInput($state));

    expect(pounds($result->base))->toBe($expected)->and($result->direct)->toBe($direct * 100);
})->with([
    'bare brick' => [UnitState::RedBrick, ['plaster' => 93_000, 'electric' => 102_000, 'flooring' => 127_500, 'painting' => 82_500, 'gypsum' => 52_500, 'bathrooms' => 120_000, 'kitchen' => 35_000, 'doors' => 57_000], 669_500],
    'semi-finished' => [UnitState::SemiFinished, ['plaster' => 15_000, 'electric' => 62_100, 'flooring' => 127_500, 'painting' => 82_500, 'gypsum' => 52_500, 'bathrooms' => 92_000, 'kitchen' => 28_000, 'doors' => 57_000], 516_600],
    'renovation' => [UnitState::Renovation, ['plaster' => 168_000, 'electric' => 102_000, 'flooring' => 127_500, 'painting' => 82_500, 'gypsum' => 52_500, 'bathrooms' => 120_000, 'kitchen' => 35_000, 'doors' => 57_000], 744_500],
]);

it('applies the level to finishes and never to rough-in', function (): void {
    expect(pounds(audit(auditInput(tier: AuditTier::Lux))->base))
        ->toMatchArray(['plaster' => 93_000, 'electric' => 90_750, 'bathrooms' => 100_000, 'doors' => 42_750])
        ->and(pounds(audit(auditInput(tier: AuditTier::UltraLux))->base))
        ->toMatchArray(['plaster' => 93_000, 'electric' => 126_750, 'bathrooms' => 164_000, 'doors' => 88_350]);
});

it('lists the hidden items, and leaves out the ones that do not apply', function (): void {
    expect(pounds(audit(auditInput())->hidden))->toBe([
        'ac' => 18_000, 'waterproofing' => 19_500, 'hauling' => 18_000, 'extraElectric' => 16_500,
        'aluminum' => 42_000, 'design' => 42_500, 'accessories' => 33_000,
    ]);

    expect(pounds(audit(auditInput(ac: 0, elevator: false, aluminum: false))->hidden))
        ->not->toHaveKeys(['ac', 'aluminum'])->toMatchArray(['hauling' => 30_000]);
});

it('grades a competing quote, both limits counting as fair', function (int $quote, QuoteRisk $level, int $percent): void {
    // Against a round total, so each limit is an exact figure.
    $risk = app(DetectQuoteRisk::class)->handle($quote * 100, 1_000_000_00, AuditorRates::fromFile());

    expect($risk?->level)->toBe($level)->and($risk?->percent)->toBe($percent);
})->with([
    [600_000, QuoteRisk::HighRisk, 40],
    [819_999, QuoteRisk::HighRisk, 18],
    [820_000, QuoteRisk::FairRange, 0],
    [1_150_000, QuoteRisk::FairRange, 0],
    [1_150_001, QuoteRisk::Overpriced, 15],
    [1_400_000, QuoteRisk::Overpriced, 40],
]);

it('says nothing about risk without a quote', function (?int $quote): void {
    expect(audit(auditInput(quote: $quote))->risk)->toBeNull();
})->with([null, 0]);

/* ------------------------------------------------------------------- the rates */

it('follows a rate changed in the panel, and dates and logs the change', function (): void {
    $rates = app(AuditorRateBook::class)->current()->values;
    travelTo(Carbon::parse('2027-02-01 12:00:00'));

    app(UpdateAuditorRates::class)->handle($rates);
    expect(app(AuditorSettings::class)->last_updated)->toBe('2026-12-24');

    app(UpdateAuditorRates::class)->handle([...$rates, 'flooring' => 900_00]);

    $log = Activity::query()->where('event', 'pricing.auditor_rates_changed')->sole();
    expect(pounds(audit(auditInput())->base)['flooring'])->toBe(135_000)
        ->and(app(AuditorSettings::class)->last_updated)->toBe(PriceBook::today())
        ->and($log->properties?->get('old'))->toBe(['flooring' => 850_00])
        ->and($log->properties?->get('new'))->toBe(['flooring' => 900_00]);
});

it('falls back to the shipped file when the stored rates are unusable', function (): void {
    $settings = app(AuditorSettings::class);
    $settings->rates = ['flooring' => 1];
    $settings->save();

    expect(audit(auditInput())->direct)->toBe(669_500_00);
});

it('refuses rates that contradict each other', function (array $change): void {
    app(UpdateAuditorRates::class)->handle([...app(AuditorRateBook::class)->current()->values, ...$change]);
})->with([[['flooring' => -1]], [['range_variance' => 10_000]], [['high_risk_ratio' => 12_000]]])->throws(InvalidArgumentException::class);

/* ----------------------------------------------------------- saving and tracking */

it('saves the audit as it was shown, with its code and lead tier', function (): void {
    Event::fake([QuoteAuditSaved::class]);
    $saved = app(SaveQuoteAudit::class)->handle(auditInput(quote: 500_000_00), 'ar');
    $shown = audit(auditInput(quote: 500_000_00))->toArray();

    app(UpdateAuditorRates::class)->handle([...app(AuditorRateBook::class)->current()->values, 'flooring' => 9_000_00]);

    $audit = QuoteAudit::query()->sole();
    expect($audit->audit_code)->toMatch('/^AUD-\d{4}-[2-9A-HJKMNP-Z]{6}$/')
        ->and($audit->is($saved))->toBeTrue()
        ->and($audit->risk_level)->toBe(QuoteRisk::HighRisk)
        ->and($audit->lead_tier)->toBe(LeadTier::HighIntent)
        ->and($audit->result()->toArray())->toEqual($shown)
        ->and($audit->trackingValue())->toBe(7_699);

    Event::assertDispatched(QuoteAuditSaved::class);
});

it('marks high intent by quote or by size', function (int $area, ?int $quote, LeadTier $tier): void {
    expect(app(SaveQuoteAudit::class)->handle(auditInput(area: $area, quote: $quote), 'ar')->lead_tier)->toBe($tier);
})->with([[139, null, LeadTier::Standard], [140, null, LeadTier::HighIntent], [60, 100_00, LeadTier::HighIntent]]);

it('records a WhatsApp click once, from a beacon with no token', function (): void {
    Event::fake([QuoteAuditWhatsappClicked::class]);
    $audit = app(SaveQuoteAudit::class)->handle(auditInput(), 'ar');
    $url = "/api/quote-audits/{$audit->audit_code}/track-whatsapp";

    post($url)->assertNoContent();
    post($url)->assertNoContent();
    post('/api/quote-audits/AUD-2612-NOPE22/track-whatsapp')->assertNotFound();

    expect($audit->refresh()->whatsapp_clicked)->toBeTrue();
    Event::assertDispatchedTimes(QuoteAuditWhatsappClicked::class, 1);
});

it('writes the Arabic WhatsApp message so it survives the URL', function (): void {
    publishAuditor();
    $audit = app(SaveQuoteAudit::class)->handle(auditInput(quote: 500_000_00), 'ar');
    $href = (string) app(AuditWhatsappLink::class)->for($audit);

    expect($href)->toStartWith('https://wa.me/201000000000?text=')->toMatch('/^[\x21-\x2a\x2c-\x7e]+$/');

    parse_str((string) parse_url($href, PHP_URL_QUERY), $query);
    expect($query['text'])->toBe(implode("\n", [
        'السلام عليكم، استخدمت كاشف المقايسات على الموقع ودي تفاصيل شقتي:',
        '- المساحة: 150 م² | الحالة: طوب أحمر',
        '- المستوى: سوبر لوكس | الغرف: 3 | الحمامات: 2 | التكييفات: 3',
        '- المنطقة: غير محدد',
        '- تقدير التكلفة الأساسية (إشراف): 692,933 - 846,918 ج.م',
        '- إجمالي البنود المخفية المتوقعة: 189,500 ج.م',
        '- معايا مقايسة بقيمة 500,000 ج.م ومحتاج مراجعتها مجاناً.',
        '- كود التقدير: #'.$audit->audit_code,
        'محتاج التفاصيل الكاملة وملف البنود لو سمحت.',
    ]));
})->group('acceptance');

/* -------------------------------------------------------------------- the page */

it('stays hidden until published, and cannot be published without WhatsApp', function (): void {
    get('/cost-auditor')->assertNotFound();
    expect(fn () => app(PublishCostAuditor::class)->handle(true))->toThrow(InvalidArgumentException::class);
    expect(app(AuditorVisibility::class)->isPublic())->toBeFalse();

    actingAs(User::factory()->role(StaffRole::Admin)->create());
    get('/cost-auditor')->assertOk()->assertSee('noindex', false);
    auth()->logout();

    expect(get('/sitemap-pages.xml')->content())->not->toContain('/cost-auditor');
    publishAuditor();
    app(AllowIndexing::class)->handle(true);

    $html = get('/cost-auditor')->assertOk()->assertDontSee('content="noindex', false)
        ->assertSee('"@type":"WebApplication"', false)->assertSee('"@type":"FAQPage"', false)
        ->assertSee(__('auditor.faq.1.q'))->content();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and(get('/sitemap-pages.xml')->content())->toContain('/cost-auditor');
    get('/en/cost-auditor')->assertOk()->assertSee('Quote auditor');
});

it('shows the result at once and announces it, asking for no phone', function (): void {
    publishAuditor();

    Livewire::test(CostAuditor::class)
        ->assertDontSee(__('auditor.resultT'))
        ->call('calculate')->assertHasNoErrors()
        ->assertDispatched('boq-calculated', fn (string $name, array $params): bool => $params['payload']['event'] === 'boq_calculated'
            && $params['payload']['audit_code'] === QuoteAudit::query()->sole()->audit_code)
        ->assertSee('692,933')->assertSee('189,500')->assertSee(__('auditor.cta'))
        ->assertDontSee(__('auditor.risk.HIGH_RISK'))->assertDontSee(__('qfPhone'));
});

it('never sends a locked amount to the browser', function (): void {
    publishAuditor();

    // Extra electrics, aluminium, design and accessories for this flat.
    Livewire::test(CostAuditor::class)->call('calculate')
        ->assertSee('19,500')->assertSee(__('auditor.item.design'))
        ->assertDontSee('16,500')->assertDontSee('42,000')->assertDontSee('42,500')->assertDontSee('33,000')
        ->assertDontSee('4250000');
})->group('acceptance');

it('grades the quote and names it on the button', function (): void {
    publishAuditor();

    Livewire::test(CostAuditor::class)->set('competitorQuote', 500_000)->call('calculate')
        ->assertSee(__('auditor.riskMsg.HIGH_RISK', ['percent' => 35]))
        ->assertSee(__('auditor.ctaQuote', ['amount' => '500,000']));
});

it('checks the limits and follows the condition with the windows', function (): void {
    publishAuditor();

    Livewire::test(CostAuditor::class)
        ->set('unitState', 'semi_finished')->assertSet('needsAluminum', false)
        ->set('unitState', 'renovation')->assertSet('needsAluminum', true)
        ->set('area', 49)->set('rooms', 7)->set('bathrooms', 0)->set('acUnits', 9)->set('tier', 'x')->set('location', 'x')
        ->call('calculate')->assertHasErrors(['area', 'rooms', 'bathrooms', 'acUnits', 'tier', 'location']);

    expect(QuoteAudit::query()->count())->toBe(0);
});

it('puts a quantity beside every item in the PDF', function (): void {
    $audit = app(SaveQuoteAudit::class)->handle(auditInput(), 'ar');

    expect($audit->quantity('flooring'))->toBe('150 م²')
        ->and($audit->quantity('doors'))->toBe('عدد 6')
        ->and($audit->quantity('waterproofing'))->toBe('عدد 3')
        ->and($audit->quantity('design'))->toBe('مقطوعية');
});

/* ------------------------------------------------------------------- the panel */

it('lets a sales agent find an audit and export it, and nobody else', function (): void {
    $audit = app(SaveQuoteAudit::class)->handle(auditInput(quote: 500_000_00), 'ar');

    actingAs(User::factory()->role(StaffRole::ContentEditor)->create());
    get('/admin/quote-audits')->assertForbidden();
    flushSession();

    actingAs(User::factory()->role(StaffRole::SalesAgent)->create());
    get('/admin/auditor-rates')->assertForbidden();
    Livewire::test(ListQuoteAudits::class)
        ->assertCanSeeTableRecords([$audit])
        ->searchTable($audit->audit_code)->assertCanSeeTableRecords([$audit])
        ->mountAction(TestAction::make('view')->table($audit))
        ->assertMountedActionModalSee('مفيش مقارنة')->assertMountedActionModalSee('42,500')
        ->unmountAction()
        ->callTableAction('pdf', $audit, ['customer_name' => 'منى'])->assertFileDownloaded(strtolower($audit->audit_code).'.pdf');

    expect(app(RenderQuoteAuditPdf::class)->handle($audit, 'منى'))->toStartWith('%PDF');
});

it('edits rates and publishes from the panel', function (): void {
    actingAs(User::factory()->role(StaffRole::Admin)->create());

    Livewire::test(AuditorRatesPage::class)
        ->assertSet('data.rates.flooring', '850.00')->assertSet('data.rates.supervision_rate', '15.00')
        ->set('data.rates.flooring', '900.5')->set('data.rates.supervision_rate', '12.5')
        ->call('save')->assertHasNoErrors();

    expect(app(AuditorRateBook::class)->current()->get('flooring'))->toBe(900_50)
        ->and(app(AuditorRateBook::class)->current()->get('supervision_rate'))->toBe(1_250);

    Livewire::test(AuditorRatesPage::class)->set('data.is_public', true)->call('save');
    expect(app(AuditorVisibility::class)->isPublic())->toBeFalse();
});

it('offers the short form to a visitor with no script, and copies the real total as one number', function (): void {
    publishAuditor();

    expect(get('/cost-auditor')->content())->toMatch('#<noscript>(?:(?!</noscript>).)*name="phone"#s');

    $page = Livewire::test(CostAuditor::class)->call('calculate')->assertHasNoErrors();
    $copied = Str::match('/data-copy="([^"]*)"/', $page->html());

    expect($copied)->toMatch('/^\d+$/');
    $page->assertSee(number_format((int) $copied));
});

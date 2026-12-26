<?php

declare(strict_types=1);

use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Models\Lead;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Tests\Support as Messages;
use Finishing\Sales\Actions\RenderQuotationPdf;
use Finishing\Sales\Actions\ReviseQuotation;
use Finishing\Sales\Actions\SendQuotation;
use Finishing\Sales\Enums\QuotationStatus;
use Finishing\Sales\Livewire\QuotationPage;
use Finishing\Sales\Mail\CustomerAnswered;
use Finishing\Sales\Models\Quotation;
use Finishing\Sales\Models\QuotationResponse;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Models\QuotationView;
use Finishing\Sales\Support\QuotationLink;
use Finishing\Sales\Support\QuotationVisibility;
use Finishing\Sales\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Laravel\Pennant\Feature;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    Mail::fake();

    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

function offered(?Lead $lead = null): QuotationVersion
{
    return Support::sent($lead)->sentVersion() ?? throw new RuntimeException;
}

/** @return array{0: string, 1: string} the flooring, and its marble */
function flooring(QuotationVersion $version): array
{
    $item = $version->sections()->firstOrFail()->items()->firstOrFail();

    return [$item->ulid, $item->options()->where('name', 'رخام')->firstOrFail()->ulid];
}

it('opens from the signed link alone, and is kept out of search', function (): void {
    $quotation = offered()->quotation;
    $link = QuotationLink::for($quotation);

    get($link)->assertOk()
        ->assertSee($quotation->reference)
        ->assertSee('10,150')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee('rel="canonical"', false);

    get('/q/'.$quotation->ulid)->assertForbidden();
    get($link.'0')->assertForbidden();
    get(str_replace($quotation->ulid, Support::draft()->ulid, $link))->assertForbidden();
});

it('is not there for a draft, or while the feature is off', function (): void {
    Support::publish();
    get(QuotationLink::for(Support::draft()))->assertNotFound();

    $version = offered();
    Feature::for(null)->deactivate(QuotationVisibility::FEATURE);
    get(QuotationLink::for($version->quotation))->assertNotFound();
    Livewire::test(QuotationPage::class, ['version' => $version])->assertNotFound();
});

it('reads in English under /en', function (): void {
    $lead = Lead::factory()->status(LeadStatus::VisitBooked)->create(['locale' => 'en']);
    $link = QuotationLink::for(offered($lead)->quotation);

    expect($link)->toContain('/en/q/');
    get($link)->assertOk()->assertSee('dir="ltr"', false)->assertSee('Accept the quotation');
});

it('changes the total when the material changes', function (): void {
    $version = offered();
    [$item, $marble] = flooring($version);

    Livewire::test(QuotationPage::class, ['version' => $version])
        ->assertSee('10,150')
        ->set("choices.{$item}", $marble)
        ->assertSee('29,635.25')
        // Nothing the browser can send is a price.
        ->set("choices.{$item}", 'made-up')
        ->assertSee('10,150');
});

it('is accepted on the chosen material, and a second tap does nothing', function (): void {
    $agent = User::factory()->role(StaffRole::SalesAgent)->create();
    $version = offered(Lead::factory()->status(LeadStatus::VisitBooked)->assignedTo($agent->id)->create());
    [$item, $marble] = flooring($version);

    $page = Livewire::test(QuotationPage::class, ['version' => $version])
        ->set("choices.{$item}", $marble)
        ->call('open', 'accept')->assertSee('29,635.25')
        ->call('accept')->assertHasNoErrors();

    $page->call('accept')->assertHasErrors('form');

    expect(QuotationResponse::query()->sole()->total)->toBe(2_963_525)
        ->and($version->quotation->refresh()->status)->toBe(QuotationStatus::Accepted);

    // Coming back shows the marble, not the default.
    Livewire::test(QuotationPage::class, ['version' => $version->fresh()])->assertSet("choices.{$item}", $marble)->assertDontSee(__('quotation.askChange'));

    Mail::assertQueued(CustomerAnswered::class, fn (CustomerAnswered $mail): bool => $mail->hasTo($agent->email));
});

it('needs words with a refusal or a request', function (string $panel, QuotationStatus $status): void {
    $version = offered();

    Livewire::test(QuotationPage::class, ['version' => $version])
        ->call('open', $panel)
        ->call('send')->assertHasErrors('message')
        ->set('message', 'السبب')
        ->call('send')->assertHasNoErrors();

    expect($version->quotation->refresh()->status)->toBe($status)
        ->and(QuotationResponse::query()->sole()->message)->toBe('السبب');
})->with([
    'changes' => ['changes', QuotationStatus::ChangesRequested],
    'reject' => ['reject', QuotationStatus::Rejected],
]);

it('closes an old tab when a newer version is sent', function (): void {
    $version = offered();
    $page = Livewire::test(QuotationPage::class, ['version' => $version]);

    app(ReviseQuotation::class)->handle($version->quotation);
    app(SendQuotation::class)->handle($version->quotation);

    $page->call('accept')->assertHasErrors('form')->assertSee(__('quotation.problem.superseded'))->assertDontSee('10,150');
    get(QuotationLink::for($version->quotation))->assertOk()->assertSee(__('quotation.version', ['number' => 2]));
});

it('says it has expired and shows no prices', function (): void {
    $link = QuotationLink::for(offered()->quotation);
    travelTo(now()->addDays(20));

    get($link)->assertOk()->assertSee(__('quotation.problem.expired'))->assertDontSee('10,150');
});

it('counts the customer opening it, not staff, and adds up the time', function (): void {
    $link = QuotationLink::for(offered()->quotation);
    get($link)->assertSee('data-quotation-view', false);
    $view = QuotationView::query()->sole();

    post(route('api.quotation-views.time', $view), ['seconds' => 75])->assertNoContent();
    expect($view->refresh()->seconds)->toBe(75);

    actingAs(User::factory()->role(StaffRole::SalesManager)->create());
    get($link)->assertOk()->assertDontSee('data-quotation-view', false);
    expect(QuotationView::query()->count())->toBe(1);
});

it('emails the customer the link', function (): void {
    $version = offered();

    $mail = Messages::mail(MessageKind::QuotationSent);
    expect($mail->hasTo('client@example.test'))->toBeTrue()
        ->and($mail->locale)->toBe('ar')
        ->and(html_entity_decode($mail->render()))->toContain($version->quotation->reference, QuotationLink::for($version->quotation), __('quotation.mail.private'));
});

it('draws a PDF of any version, old ones included', function (): void {
    $version = offered();
    $quotation = $version->quotation;
    app(ReviseQuotation::class)->handle($quotation);
    app(SendQuotation::class)->handle($quotation);

    foreach (Quotation::query()->findOrFail($quotation->id)->versions as $each) {
        expect(app(RenderQuotationPdf::class)->handle($each))->toStartWith('%PDF')
            ->and(RenderQuotationPdf::fileName($each))->toEndWith("-v{$each->number}.pdf");
    }

    Livewire::test(QuotationPage::class, ['version' => $quotation->sentVersion()])
        ->call('download')->assertFileDownloaded(strtolower($quotation->reference).'-v2.pdf');
});

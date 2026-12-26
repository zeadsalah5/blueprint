<?php

declare(strict_types=1);

use chillerlan\QRCode\QRCode;
use Finishing\Aftercare\Actions\CancelWarranty;
use Finishing\Aftercare\Actions\EditWarrantyDraft;
use Finishing\Aftercare\Actions\IssueWarranty;
use Finishing\Aftercare\Actions\PrepareWarranty;
use Finishing\Aftercare\Actions\RenderWarrantyPdf;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Mail\AftercareNotice;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Models\WarrantyTemplate;
use Finishing\Aftercare\Support\QrImage;
use Finishing\Aftercare\Tests\Support;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Projects\Actions\ChangeProjectStatus;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Tests\Support as Projects;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

beforeEach(fn () => Projects::fakes());

it('drafts a warranty at the handover, once', function (): void {
    Support::template();
    $project = Support::handedOver();
    $draft = Warranty::query()->sole();

    expect($draft->status)->toBe(WarrantyStatus::Draft)->and($draft->project_id)->toBe($project->id)
        ->and($draft->reference)->toBeNull()->and($draft->items->pluck('months', 'name')->all())->toBe(['السباكة' => 12, 'الدهانات' => 6]);

    app(ChangeProjectStatus::class)->handle($project, ProjectStatus::Active);
    app(ChangeProjectStatus::class)->handle($project, ProjectStatus::Completed);
    expect(Warranty::count())->toBe(1);
});

it('hands over without a template, and invents no warranty', function (): void {
    $project = Support::handedOver();

    expect($project->status)->toBe(ProjectStatus::Completed)->and(Warranty::count())->toBe(0);
    expect(fn () => app(PrepareWarranty::class)->handle($project->id))->toThrow(AftercareRefused::class);
});

it('prefers the template of the home\'s own type', function (): void {
    Support::template();
    WarrantyTemplate::query()->create(['name' => 'فيلات', 'property_type' => PropertyType::Villa, 'items' => [['name' => 'العزل', 'months' => 60]]]);
    $project = Projects::started();
    $project->update(['property_type' => PropertyType::Villa]);
    app(ChangeProjectStatus::class)->handle($project, ProjectStatus::Completed);

    expect(Warranty::query()->sole()->items->pluck('name')->all())->toBe(['العزل']);
});

it('counts every item from the handover, however late the paper is', function (): void {
    travelTo('2026-01-31 12:00:00');
    Support::template();
    Support::handedOver();
    travelTo('2026-03-10 12:00:00');
    $warranty = Warranty::query()->sole();
    app(IssueWarranty::class)->handle($warranty, null);
    app(IssueWarranty::class)->handle($warranty, null);

    expect($warranty->reference)->toMatch('/^WR-26-\d{5}$/')
        ->and($warranty->starts_on?->toDateString())->toBe('2026-01-31')
        ->and($warranty->items->map(fn ($item) => $item->ends_on?->toDateString())->all())->toBe(['2027-01-31', '2026-07-31']);
});

it('is never edited once issued, only cancelled and written again', function (): void {
    [$project, $warranty] = Support::guaranteed();

    expect(fn () => app(EditWarrantyDraft::class)->handle($warranty, [['name' => 'x', 'months' => 1]], null))->toThrow(AftercareRefused::class)
        ->and(fn () => $warranty->update(['terms' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $warranty->items->firstOrFail()->update(['months' => 99]))->toThrow(LogicException::class);
    $warranty->refresh();

    app(CancelWarranty::class)->handle($warranty, 'غلطة في المدة', null);
    $next = app(PrepareWarranty::class)->handle($project->id);
    app(EditWarrantyDraft::class)->handle($next, [['name' => 'السباكة', 'months' => 24]], null);
    app(IssueWarranty::class)->handle($next, null);

    expect($next->id)->not->toBe($warranty->id)->and($next->items->pluck('months')->all())->toBe([24])
        ->and($warranty->refresh()->status)->toBe(WarrantyStatus::Cancelled);
    get('/warranty/'.$warranty->ulid)->assertOk()->assertSee(__('aftercare.check.cancelled'))->assertDontSee('غلطة في المدة');
    get('/warranty/'.$next->ulid)->assertOk()->assertSee(__('aftercare.check.valid'));
});

it('prints a code that opens the page of that very certificate', function (): void {
    [, $warranty] = Support::guaranteed();
    $read = (string) (new QRCode)->readFromBlob(QrImage::png($warranty->verificationUrl()));

    expect($read)->toBe(url('/warranty/'.$warranty->ulid));
    get($read)->assertOk()->assertSee((string) $warranty->reference)->assertSee('السباكة')->assertSee('noindex', false);
    expect(app(RenderWarrantyPdf::class)->handle($warranty))->toStartWith('%PDF');
});

it('says nothing about whose home it is', function (): void {
    [$project, $warranty] = Support::guaranteed();
    $page = get('/warranty/'.$warranty->ulid)->assertOk();

    foreach (array_filter([$project->customer->name, $project->customer->phone, $project->customer->email, $project->reference, $project->contract_reference, $project->ulid]) as $private) {
        $page->assertDontSee($private);
    }
});

it('shows no draft and no made-up certificate', function (): void {
    Support::template();
    Support::handedOver();

    get('/warranty/'.Warranty::query()->sole()->ulid)->assertNotFound();
    get('/warranty/01ARZ3NDEKTSV4RRFFQ69G5FAV')->assertNotFound();
});

it('stays covered through the last day in Cairo, then says it ended', function (): void {
    travelTo('2026-01-15 12:00:00');
    [, $warranty] = Support::guaranteed();

    // 23:30 in Cairo on the last day.
    travelTo('2027-01-15 21:30:00');
    get('/warranty/'.$warranty->ulid)->assertSee(__('aftercare.check.valid'));
    travelTo('2027-01-15 22:30:00');
    get('/warranty/'.$warranty->ulid)->assertSee(__('aftercare.check.ended'));
});

it('writes to the customer only while this is open to them', function (): void {
    Support::guaranteed();
    Mail::assertNotQueued(AftercareNotice::class);

    Support::open();
    [$project] = Support::guaranteed();
    Mail::assertQueued(AftercareNotice::class, fn (AftercareNotice $mail): bool => $mail->kind === 'warranty' && $mail->hasTo((string) $project->customer->email));
    Mail::assertQueued(AftercareNotice::class, 1);
});

<?php

declare(strict_types=1);

use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Actions\ChangeProjectStatus;
use Finishing\Projects\Actions\HidePhoto;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Models\DailyReport;
use Finishing\Projects\Models\MaterialRequest;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Models\ReportPhoto;
use Finishing\Projects\Models\SiteCheckIn;
use Finishing\Projects\Models\SiteIssue;
use Finishing\Projects\Support\PhotoFiles;
use Finishing\Projects\Tests\Support;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Pennant\Feature;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\flushSession;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Support::fakes();
    Feature::for(null)->activate(PanelFeature::FieldApp->value);
    Feature::for(null)->activate(PanelFeature::ClientPortal->value);
});

/**
 * What the phone sends.
 *
 * @param  array<string, mixed>  $data
 * @return TestResponse<Response>
 */
function fromSite(string $kind, Project $project, array $data = [], ?string $id = null, ?UploadedFile $file = null): TestResponse
{
    return post('/field/sync', array_filter([
        'id' => $id ?? (string) Str::uuid(),
        'kind' => $kind,
        'data' => json_encode(['project' => $project->ulid, 'at' => now()->toIso8601String()] + $data),
        'file' => $file,
    ]), ['Accept' => 'application/json']);
}

function sitePhoto(Project $project, string $parent, ?string $id = null): ReportPhoto
{
    $id ??= (string) Str::uuid();
    fromSite('photo', $project, ['parent' => $parent, 'position' => 0], $id, UploadedFile::fake()->image('p.jpg', 1600, 1200))->assertOk();

    return ReportPhoto::query()->where('client_id', $id)->sole();
}

it('gives a supervisor their own projects under way, and nobody else\'s', function (): void {
    $mine = Support::started();
    Support::started();
    actingAs(Support::supervisor($mine));

    getJson('/field/data')->assertOk()->assertJsonCount(1, 'projects')
        ->assertJsonPath('projects.0.id', $mine->ulid)->assertJsonCount(9, 'projects.0.phases')->assertJsonPath('projects.0.checkedInAt', null);

    fromSite('check_in', $mine)->assertOk();
    expect(getJson('/field/data')->json('projects.0.checkedInAt'))->toEndWith('Z');

    app(ChangeProjectStatus::class)->handle($mine, ProjectStatus::Completed);
    getJson('/field/data')->assertJsonCount(0, 'projects');
    // Written before the handover, sent after it.
    fromSite('report', $mine, ['note' => 'آخر تقرير', 'phases' => []])->assertOk();
});

it('refuses anything for a project that is not the sender\'s', function (): void {
    $mine = Support::started();
    $other = Support::started();
    actingAs(Support::supervisor($mine));

    foreach (['check_in' => [], 'report' => ['note' => 'x', 'phases' => []], 'issue' => ['title' => 'x'], 'material' => ['name' => 'x', 'quantity' => '1']] as $kind => $data) {
        fromSite($kind, $other, $data)->assertConflict()->assertJsonPath('message', __('field.notYourProject'));
    }

    expect(SiteCheckIn::query()->count() + DailyReport::query()->count() + SiteIssue::query()->count() + MaterialRequest::query()->count())->toBe(0);
});

it('moves the phases of its own project with a report', function (): void {
    $project = Support::started();
    $foreign = Support::started()->phases()->firstOrFail();
    actingAs(Support::supervisor($project));
    $phase = $project->phases()->firstOrFail();

    fromSite('report', $project, ['note' => 'خلصنا الهدم', 'phases' => [['id' => $phase->ulid, 'progress' => 100], ['id' => $foreign->ulid, 'progress' => 50]]])->assertOk();
    fromSite('report', $project, ['phases' => [['id' => $phase->ulid, 'progress' => 101]]])->assertUnprocessable();

    expect($phase->refresh()->progress)->toBe(100)->and($foreign->refresh()->progress)->toBe(0)
        ->and(DailyReport::query()->sole()->note)->toBe('خلصنا الهدم');
});

it('checks in once a day, and does not believe a broken clock', function (): void {
    $project = Support::started();
    actingAs(Support::supervisor($project));
    fromSite('check_in', $project)->assertOk();
    fromSite('check_in', $project)->assertOk();
    fromSite('check_in', $project, ['at' => '2050-01-01T10:00:00Z'])->assertOk();

    expect(SiteCheckIn::query()->count())->toBe(1);
});

it('keeps a photo once, in two sizes, on the private disk', function (): void {
    $project = Support::started();
    actingAs(Support::supervisor($project));
    fromSite('report', $project, ['phases' => []], $report = (string) Str::uuid())->assertOk();
    $photo = sitePhoto($project, $report, $id = (string) Str::uuid());
    fromSite('photo', $project, ['parent' => $report], $id, UploadedFile::fake()->image('p.jpg', 1600, 1200))->assertExactJson(['recorded' => false]);

    expect(ReportPhoto::query()->count())->toBe(1);

    foreach (PhotoFiles::SIZES as $size) {
        $info = getimagesizefromstring((string) Storage::disk('local')->get(PhotoFiles::path($project->ulid, $photo->client_id, $size)));
        expect($info === false ? null : [$info[0], $info['mime']])->toBe([$size, 'image/webp']);
    }
});

it('refuses a photo with no report, of the wrong size or that is no photo', function (): void {
    $project = Support::started();
    actingAs(Support::supervisor($project));
    $image = UploadedFile::fake()->image('p.jpg', 100, 100);
    fromSite('photo', $project, ['parent' => (string) Str::uuid()], null, $image)->assertConflict()->assertJsonPath('message', __('field.orphanPhoto'));

    fromSite('report', $project, ['phases' => []], $report = (string) Str::uuid())->assertOk();
    fromSite('photo', $project, ['parent' => $report], null, UploadedFile::fake()->image('big.jpg', 2400, 100))->assertConflict();
    fromSite('photo', $project, ['parent' => $report], null, UploadedFile::fake()->createWithContent('x.jpg', 'not a picture'))->assertConflict();
    expect(ReportPhoto::query()->count())->toBe(0);
});

it('shows a photo to its customer and the staff of the project, and to nobody else', function (): void {
    $project = Support::started();
    $other = Support::started();
    actingAs(Support::supervisor($project));
    fromSite('report', $project, ['phases' => []], $report = (string) Str::uuid())->assertOk();
    fromSite('issue', $project, ['title' => 'شرخ'], $issue = (string) Str::uuid())->assertOk();
    $photo = sitePhoto($project, $report);
    $internal = sitePhoto($project, $issue);

    $sees = function (?User $staff, ?Project $customerOf, ReportPhoto $which): int {
        flushSession();
        auth('web')->logout();
        auth('customer')->logout();

        if ($staff !== null) {
            // Named, because signing a customer in changes the default guard.
            actingAs($staff, 'web');
        }

        if ($customerOf !== null) {
            actingAs($customerOf->customer, 'customer');
        }

        return get($which->url(400))->getStatusCode();
    };

    expect($sees(null, null, $photo))->toBe(404)
        ->and($sees(null, $project, $photo))->toBe(200)
        ->and($sees(null, $other, $photo))->toBe(404)
        ->and($sees(null, $project, $internal))->toBe(404)
        ->and($sees(Support::manager($project), null, $internal))->toBe(200)
        ->and($sees(Support::manager($other), null, $photo))->toBe(404)
        ->and($sees(Support::staff(StaffRole::SeoManager), null, $photo))->toBe(404);

    app(HidePhoto::class)->handle($photo, true);
    expect($sees(null, $project, $photo))->toBe(404)->and($sees(Support::manager($project), null, $photo))->toBe(200);
    app(HidePhoto::class)->handle($photo, false);
    expect($sees(null, $project, $photo))->toBe(200);

    $project->customer->update(['is_active' => false]);
    expect($sees(null, $project->refresh(), $photo))->toBe(404);
});

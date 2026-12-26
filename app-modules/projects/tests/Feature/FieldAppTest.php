<?php

declare(strict_types=1);

use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Projects\Contracts\FieldHandler;
use Finishing\Projects\Data\SubmissionData;
use Finishing\Projects\Enums\SubmissionKind;
use Finishing\Projects\Field\FieldHandlers;
use Finishing\Projects\Models\FieldSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Pennant\Feature;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\flushSession;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

final class CountingHandler implements FieldHandler
{
    /** @var list<SubmissionData> */
    public static array $seen = [];

    public static bool $breaks = false;

    public function rules(): array
    {
        return ['note' => ['required', 'string'], 'file' => ['nullable', 'image']];
    }

    public function handle(SubmissionData $submission): void
    {
        self::$seen[] = $submission;

        if (self::$breaks) {
            throw new RuntimeException('disk full');
        }
    }
}

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    Feature::for(null)->activate(PanelFeature::FieldApp->value);
    CountingHandler::$seen = [];
    CountingHandler::$breaks = false;
    // The receiving end alone: the real handlers have tests of their own.
    app()->instance(FieldHandlers::class, new FieldHandlers);
    app(FieldHandlers::class)->register(SubmissionKind::Report, CountingHandler::class);
});

/**
 * @param  array<string, mixed>  $with
 * @return array<string, mixed>
 */
function fieldSubmission(array $with = []): array
{
    return [...['id' => (string) Str::uuid(), 'kind' => 'report', 'data' => json_encode(['note' => 'تم'])], ...$with];
}

it('records something once, however many times the phone sends it', function (): void {
    actingAs($supervisor = User::factory()->role(StaffRole::SiteSupervisor)->create());
    $sent = fieldSubmission();

    postJson('/field/sync', $sent)->assertOk()->assertExactJson(['recorded' => true]);
    postJson('/field/sync', $sent)->assertOk()->assertExactJson(['recorded' => false]);

    expect(CountingHandler::$seen)->toHaveCount(1)
        ->and(CountingHandler::$seen[0]->userId)->toBe($supervisor->id)
        ->and(FieldSubmission::count())->toBe(1);
});

it('leaves no receipt when recording fails, so the next try works', function (): void {
    actingAs(User::factory()->role(StaffRole::SiteSupervisor)->create());
    $sent = fieldSubmission();
    CountingHandler::$breaks = true;
    postJson('/field/sync', $sent)->assertServerError();
    expect(FieldSubmission::count())->toBe(0);

    CountingHandler::$breaks = false;
    postJson('/field/sync', $sent)->assertOk()->assertExactJson(['recorded' => true]);
});

it('refuses for good what can never be recorded', function (): void {
    actingAs(User::factory()->role(StaffRole::SiteSupervisor)->create());
    $sent = fieldSubmission();
    postJson('/field/sync', $sent)->assertOk();

    postJson('/field/sync', fieldSubmission(['data' => '{}']))->assertUnprocessable();
    postJson('/field/sync', fieldSubmission(['kind' => 'nonsense']))->assertUnprocessable();
    postJson('/field/sync', fieldSubmission(['id' => 'abc']))->assertUnprocessable();
    // Nothing registered for it.
    postJson('/field/sync', fieldSubmission(['kind' => 'issue']))->assertConflict();

    // The session is tied to the first person's password.
    flushSession();
    actingAs(User::factory()->role(StaffRole::SiteSupervisor)->create());
    postJson('/field/sync', $sent)->assertConflict();
    expect(FieldSubmission::count())->toBe(1);
});

it('takes a photo with it', function (): void {
    actingAs(User::factory()->role(StaffRole::SiteSupervisor)->create());
    post('/field/sync', fieldSubmission(['file' => UploadedFile::fake()->image('photo.jpg', 40, 30)]), ['Accept' => 'application/json'])->assertOk();
    post('/field/sync', fieldSubmission(['file' => UploadedFile::fake()->create('photo.jpg', 4, 'text/html')]), ['Accept' => 'application/json'])->assertUnprocessable();

    expect(CountingHandler::$seen)->toHaveCount(1)->and(CountingHandler::$seen[0]->file)->not->toBeNull();
});

it('tells the phone it is signed out, and lets no one else in', function (): void {
    getJson('/field/data')->assertUnauthorized();
    postJson('/field/sync', fieldSubmission())->assertUnauthorized();
    get('/field/app')->assertRedirect('/field/login');

    actingAs(User::factory()->role(StaffRole::SeoManager)->create());
    getJson('/field/data')->assertForbidden();
});

it('gives the phone a page to keep that says nothing about anybody', function (): void {
    actingAs($supervisor = User::factory()->role(StaffRole::SiteSupervisor)->create());

    // Livewire remembers an earlier test in this process, and would add its script.
    Livewire::flushState();
    get('/field/app')->assertOk()->assertDontSee($supervisor->name)->assertDontSee(session()->token());
    getJson('/field/data')->assertOk()->assertExactJson([
        'user' => ['id' => $supervisor->ulid, 'name' => $supervisor->name], 'projects' => [], 'visits' => [],
    ]);
});

it('can be installed, and lands there after sign-in', function (): void {
    get('/field/sw.js')->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=utf-8')->assertSee('/field/app', false);
    get('/field/manifest.webmanifest')->assertOk()->assertJsonPath('start_url', '/field/app');

    foreach (['field-180', 'field-192', 'field-512'] as $icon) {
        expect(public_path("icons/{$icon}.png"))->toBeFile();
    }

    actingAs(User::factory()->role(StaffRole::SiteSupervisor)->create());
    get('/field')->assertRedirect('/field/app');
});

it('does not exist until the owner opens it', function (): void {
    Feature::for(null)->deactivate(PanelFeature::FieldApp->value);
    actingAs(User::factory()->role(StaffRole::SiteSupervisor)->create());

    foreach (['/field', '/field/app', '/field/login', '/field/sw.js'] as $path) {
        get($path)->assertNotFound();
    }
});

it('keeps every script the app needs, those it imports too', function (): void {
    actingAs(User::factory()->role(StaffRole::SiteSupervisor)->create());
    $path = public_path('build/manifest.json');
    File::shouldReceive('exists')->with($path)->andReturnTrue();
    File::shouldReceive('json')->with($path)->andReturn([
        'resources/js/field.js' => ['file' => 'assets/field.js', 'imports' => ['_a.js']],
        '_a.js' => ['file' => 'assets/a.js', 'imports' => ['_b.js']],
        '_b.js' => ['file' => 'assets/b.js', 'imports' => ['_a.js']],
    ]);

    get('/field/sw.js')->assertOk()->assertSee('/build/assets/a.js', false)->assertSee('/build/assets/b.js', false);
});

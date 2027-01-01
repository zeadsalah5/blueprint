<?php

declare(strict_types=1);

use Finishing\Content\Filament\Resources\Pages\EditPost;
use Finishing\Content\Models\Post;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Portfolio\Filament\Resources\Pages\EditShowcaseProject;
use Finishing\Portfolio\Models\ShowcaseProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    actingAs(User::factory()->role(StaffRole::Admin)->create());
});

it('renders every content and portfolio screen on the admin panel', function (string $path): void {
    get($path)->assertSuccessful();
})->with([
    '/admin/posts',
    '/admin/posts/create',
    '/admin/post-categories',
    '/admin/post-categories/create',
    '/admin/authors',
    '/admin/authors/create',
    '/admin/showcase-projects',
    '/admin/showcase-projects/create',
]);

dataset('publishable', [
    'article' => [EditPost::class, Post::class],
    'project' => [EditShowcaseProject::class, ShowcaseProject::class],
]);

it('saves an edit to a published record, and can still archive it', function (string $page, string $model, int $days): void {
    $record = $model::factory()->create(['status' => PublishStatus::Published, 'published_at' => now()->addDays($days)]);

    Livewire::test($page, ['record' => $record->getRouteKey()])
        ->fillForm(['title' => ['ar' => 'عنوان معدّل']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($record->refresh()->getTranslation('title', 'ar'))->toBe('عنوان معدّل')
        ->and($record->status)->toBe(PublishStatus::Published);

    Livewire::test($page, ['record' => $record->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Archived->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($record->refresh()->status)->toBe(PublishStatus::Archived);
})->with('publishable')->with(['live' => -1, 'scheduled' => 3]);

// Articles are the exception (ADR 172): see PublishPostTest.
it('will not let the edit form publish a draft project', function (): void {
    $record = ShowcaseProject::factory()->create(['status' => PublishStatus::Draft]);

    Livewire::test(EditShowcaseProject::class, ['record' => $record->getRouteKey()])
        ->fillForm(['status' => PublishStatus::Published->value])
        ->call('save')
        ->assertHasFormErrors(['status']);

    expect($record->refresh()->status)->toBe(PublishStatus::Draft);
});

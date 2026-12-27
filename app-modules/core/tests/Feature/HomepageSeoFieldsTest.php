<?php

declare(strict_types=1);

use Finishing\Core\Filament\Pages\HomepageSettingsPage;
use Finishing\Core\Settings\HomepageSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

it('saves the homepage search title and description from the panel', function (): void {
    Role::findOrCreate(StaffRole::Admin->value, 'web');
    actingAs(User::factory()->role(StaffRole::Admin)->create());

    Livewire::test(HomepageSettingsPage::class)
        ->assertSee(__('seo.tab'))
        // Both are optional: the page saves as it was.
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm(['seo_title' => ['ar' => 'عنوان البحث'], 'seo_description' => ['ar' => 'وصف البحث']])
        ->call('save')
        ->assertHasNoFormErrors();

    $saved = app(HomepageSettings::class);
    $saved->refresh();

    expect($saved->seoTitle('ar'))->toBe('عنوان البحث')
        ->and($saved->seoDescription('ar'))->toBe('وصف البحث')
        ->and($saved->seoTitle('en'))->toBeNull()
        ->and($saved->heroTitle('ar'))->not->toBeNull();
});

<?php

declare(strict_types=1);

use Finishing\Core\Filament\Pages\HomepageSettingsPage;
use Finishing\Core\Models\SiteImage;
use Finishing\Core\Settings\HomepageSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
    Queue::fake();
    Role::findOrCreate(StaffRole::Admin->value, 'web');
    actingAs(User::factory()->role(StaffRole::Admin)->create());
});

it('keeps the wording the page already had', function (): void {
    get('/')->assertSee('سبع خطوات واضحة من أول مكالمة حتى التسليم', false)->assertSee('مشروعك يبدأ بخطوة', false);
    get('/en')->assertSee('Seven clear steps from first call to handover', false);
});

it('lets the owner reword a section and drop a line', function (): void {
    Livewire::test(HomepageSettingsPage::class)
        ->fillForm(['section_texts' => [
            'ar' => ['procTitle' => 'شغلنا خطوة بخطوة', 'heroExplore' => null, 'ctaText' => null],
            'en' => ['procTitle' => null],
        ]])
        ->call('save')
        ->assertHasNoFormErrors();

    get('/')->assertSee('شغلنا خطوة بخطوة', false)
        ->assertDontSee('استكشف أعمالنا', false)
        ->assertDontSee('احكيلنا عن مشروعك ودعنا', false)
        // The rest of the wording survives the save.
        ->assertSee('مشروعك يبدأ بخطوة', false);

    // A line emptied in English stays empty there, and is never the Arabic one.
    get('/en')->assertDontSee('Seven clear steps', false)->assertDontSee('شغلنا خطوة بخطوة', false);
    expect(app(HomepageSettings::class)->sectionText('noSuchLine', 'ar'))->toBeNull();
});

it('puts the panel images in the about section', function (): void {
    Livewire::test(HomepageSettingsPage::class)
        ->fillForm([
            'about_main' => [UploadedFile::fake()->image('team.jpg', 900, 1100)],
            'image_alt' => [SiteImage::ABOUT_MAIN => ['ar' => 'فني يركب بلاط']],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    get('/')->assertSee('alt="فني يركب بلاط"', false);
});

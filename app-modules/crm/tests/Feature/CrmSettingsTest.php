<?php

declare(strict_types=1);

use Finishing\Analytics\Filament\Pages\AnalyticsSettingsPage;
use Finishing\Analytics\Settings\AnalyticsSettings;
use Finishing\Crm\Actions\ChangeLeadStatus;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Crm\Filament\Pages\QuoteFormSettingsPage;
use Finishing\Crm\Filament\RelationManagers\TimelineRelationManager;
use Finishing\Crm\Filament\Resources\Pages\EditLead;
use Finishing\Crm\Models\Lead;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

/** The quote settings as stored, not as cached by the last save. */
function storedQuoteSettings(): QuoteFormSettings
{
    app(QuoteFormSettings::class)->refresh();

    return app(QuoteFormSettings::class);
}

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    actingAs(User::factory()->role(StaffRole::Admin)->create());
});

it('saves the quote form unchanged when nothing was edited', function (): void {
    $before = app(QuoteFormSettings::class)->toArray();

    Livewire::test(QuoteFormSettingsPage::class)->call('save')->assertHasNoFormErrors();

    $after = storedQuoteSettings()->toArray();
    $before['upload_extensions'] = ['jpg', 'png', 'webp'];

    expect($after)->toEqual($before);
});

it('stores budget bands as sorted piasters', function (): void {
    Livewire::test(QuoteFormSettingsPage::class)
        ->fillForm(['budget_bands' => [['pounds' => '300000'], ['pounds' => '0'], ['pounds' => '300000']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(storedQuoteSettings()->budget_bands)->toBe([0, 300_000_00]);
});

it('gives a new start option a key and keeps the existing ones', function (): void {
    Livewire::test(QuoteFormSettingsPage::class)
        ->fillForm(['start_window_rows' => [
            ['key' => '1m', 'ar' => 'فورًا', 'en' => 'Now'],
            ['key' => null, 'ar' => 'بعد سنة', 'en' => 'In a year'],
        ]])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = storedQuoteSettings();

    expect($settings->startWindows('ar'))->toHaveCount(2)->toHaveKey('1m', 'فورًا')
        ->and(array_values($settings->startWindows('en')))->toBe(['Now', 'In a year']);
});

it('accepts a real container id and refuses anything else', function (): void {
    Livewire::test(AnalyticsSettingsPage::class)
        ->fillForm(['gtm_container_id' => '<script>'])
        ->call('save')
        ->assertHasFormErrors(['gtm_container_id']);

    Livewire::test(AnalyticsSettingsPage::class)
        ->fillForm(['gtm_container_id' => 'GTM-ABC1234'])
        ->call('save')
        ->assertHasNoFormErrors();

    app(AnalyticsSettings::class)->refresh();

    expect(app(AnalyticsSettings::class)->gtm_container_id)->toBe('GTM-ABC1234');
});

it('keeps both screens away from a sales agent', function (): void {
    actingAs(User::factory()->role(StaffRole::SalesAgent)->create());

    expect(QuoteFormSettingsPage::canAccess())->toBeFalse()
        ->and(AnalyticsSettingsPage::canAccess())->toBeFalse();
});

it('tells the story of a lead once, in words', function (): void {
    $agent = User::factory()->role(StaffRole::SalesAgent)->create(['name' => 'Mona']);
    $lead = Lead::factory()->create(['assigned_to' => null]);
    $lead->forceFill(['assigned_to' => $agent->id])->save();
    app(ChangeLeadStatus::class)->handle($lead, LeadStatus::Lost, 'السعر');

    $html = Livewire::test(TimelineRelationManager::class, ['ownerRecord' => $lead, 'pageClass' => EditLead::class])
        ->assertSee('Mona')
        ->assertSee('السعر')
        ->html();

    // One line per move: the model's own log used to repeat it.
    expect(substr_count($html, 'الحالة: '))->toBe(1);
});

it('opens a lead that carries a budget, and shows the project', function (): void {
    $lead = Lead::factory()->create([
        'budget_min' => 200_000_00,
        'budget_max' => 500_000_00,
        'start_window' => '3m',
        'size_sqm' => 137,
    ]);

    Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
        ->assertSuccessful()
        ->assertSee('200,000')
        ->assertSee('خلال 1–3 أشهر')
        ->assertSee('137')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($lead->refresh()->budget_min?->piasters)->toBe(200_000_00);
});

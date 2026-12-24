<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Finishing\Core\Enums\PanelFeature;
use Finishing\Identity\Actions\SwitchPanel;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Exceptions\PanelCannotOpen;
use Finishing\Identity\Filament\Pages\PanelsPage;
use Finishing\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    foreach (StaffRole::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }
});

it('does not open the portal with nothing to send a code with', function (): void {
    config(['mail.default' => 'log']);
    $switch = app(SwitchPanel::class);

    expect(fn () => $switch->handle(PanelFeature::ClientPortal, true))->toThrow(PanelCannotOpen::class)
        ->and(PanelFeature::ClientPortal->isOpen())->toBeFalse();

    // The supervisors sign in with a password.
    $switch->handle(PanelFeature::FieldApp, true);
    expect(PanelFeature::FieldApp->isOpen())->toBeTrue();

    config(['mail.default' => 'smtp', 'mail.from.address' => 'office@finishing.test']);
    $switch->handle(PanelFeature::ClientPortal, true);
    $switch->handle(PanelFeature::ClientPortal, true);
    expect(PanelFeature::ClientPortal->isOpen())->toBeTrue()
        ->and(DB::table('activity_log')->where('event', 'panel.switched')->count())->toBe(2);

    $switch->handle(PanelFeature::ClientPortal, false);
    expect(PanelFeature::ClientPortal->isOpen())->toBeFalse();
});

it('is the administrators\' switch', function (): void {
    actingAs(User::factory()->role(StaffRole::ProjectManager)->create());
    get('/admin/panels')->assertForbidden();
});

it('is worked from the panel', function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    actingAs(User::factory()->role(StaffRole::Admin)->create());
    get('/admin/panels')->assertOk()->assertSee('/portal')->assertSee('/field');
    Livewire::test(PanelsPage::class)->assertOk();
});

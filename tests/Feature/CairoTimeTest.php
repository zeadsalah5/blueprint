<?php

declare(strict_types=1);

use Filament\Forms\Components\DateTimePicker;
use Filament\Tables\Columns\TextColumn;
use Finishing\Crm\Support\LeadReference;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Seo\Filament\Resources\Pages\ListNotFoundHits;
use Finishing\Seo\Models\NotFoundHit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

uses(RefreshDatabase::class);

it('shows a stored time in Cairo, on a screen that says nothing about it', function (): void {
    Role::findOrCreate(StaffRole::Admin->value, 'web');
    actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(StaffRole::Admin->value)));

    NotFoundHit::query()->forceCreate(['path' => '/gone', 'hits' => 1, 'last_hit_at' => '2026-12-29 22:30:00']);

    Livewire::test(ListNotFoundHits::class)->assertSee('2026-12-30 00:30')->assertDontSee('2026-12-29 22:30');
});

it('reads a typed time as Cairo, and leaves a plain date alone', function (): void {
    expect(DateTimePicker::make('published_at')->getTimezone())->toBe('Africa/Cairo')
        ->and(TextColumn::make('paid_on')->date()->getTimezone())->toBe('UTC')
        ->and(config('app.timezone'))->toBe('UTC');
});

it('numbers a lead by the year in Cairo', function (): void {
    travelTo('2026-12-31 22:30:00');

    expect(LeadReference::next())->toStartWith('L-27-');
});

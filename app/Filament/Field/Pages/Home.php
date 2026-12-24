<?php

declare(strict_types=1);

namespace App\Filament\Field\Pages;

use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** /field, where sign-in lands, hands over to the app. */
class Home extends Page
{
    protected static ?string $slug = '/';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    public static function getNavigationLabel(): string
    {
        return (string) __('field.app');
    }

    public function mount(): void
    {
        $this->redirect(route('filament.field.app'));
    }
}

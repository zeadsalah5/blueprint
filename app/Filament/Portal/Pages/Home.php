<?php

declare(strict_types=1);

namespace App\Filament\Portal\Pages;

use Filament\Pages\Page;

/** /portal, where sign-in lands, hands over to the customer's projects. */
class Home extends Page
{
    protected static ?string $slug = '/';

    public function mount(): void
    {
        $this->redirect(route('filament.portal.projects'));
    }
}

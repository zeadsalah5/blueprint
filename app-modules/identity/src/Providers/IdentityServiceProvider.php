<?php

declare(strict_types=1);

namespace Finishing\Identity\Providers;

use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/identity.php', 'identity');
    }

    public function boot(): void
    {
        //
    }
}

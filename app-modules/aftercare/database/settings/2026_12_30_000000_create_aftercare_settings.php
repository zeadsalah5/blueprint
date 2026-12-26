<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // The owner's to fill in, both.
        $this->migrator->add('aftercare.review_url', null);
        $this->migrator->add('aftercare.checks', []);
        $this->migrator->add('aftercare.review_after_days', 3);
    }
};

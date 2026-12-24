<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pricing.headline_service_id', null);
        $this->migrator->add('pricing.faqs', []);
    }

    public function down(): void
    {
        $this->migrator->delete('pricing.headline_service_id');
        $this->migrator->delete('pricing.faqs');
    }
};

<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Measurement starts switched off, because nobody has given us a container.
 *
 * Shipping a placeholder id would put a request to Google on every page of a
 * site that is not being measured, which is a cost with no benefit — and it
 * would read as configured to the next person who looked.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('analytics.gtm_container_id', null);
        $this->migrator->add('analytics.track_conversions', true);
    }

    public function down(): void
    {
        foreach (['gtm_container_id', 'track_conversions'] as $property) {
            $this->migrator->delete("analytics.{$property}");
        }
    }
};

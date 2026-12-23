<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The start-time options in English, from the board's own English copy.
 *
 * Only the Arabic was stored, so /en/quote showed Arabic options.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('quote_form.start_windows_en', [
            '1m' => 'Within a month',
            '3m' => 'In 1–3 months',
            '6m' => 'In 3–6 months',
            'tbd' => 'Not decided yet',
        ]);
    }

    public function down(): void
    {
        $this->migrator->delete('quote_form.start_windows_en');
    }
};

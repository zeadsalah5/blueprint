<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Align the start-time options with the quote board.
 *
 * The first migration guessed four windows before the board had been read.
 * `docs/design/pages-desktop-ar/Quote.html` lists its own four, and the design
 * kit is the source of truth for what a visitor is asked
 * (CLAUDE.md), so the guess loses. The board has no "as soon as possible"
 * and does have "within 3-6 months", which is the difference that matters.
 *
 * The keys are the board's, so a developer comparing the two can see they are
 * the same list.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('quote_form.start_windows', fn (): array => [
            '1m' => 'خلال شهر',
            '3m' => 'خلال 1–3 أشهر',
            '6m' => 'خلال 3–6 أشهر',
            'tbd' => 'لم أحدد بعد',
        ]);
    }

    public function down(): void
    {
        $this->migrator->update('quote_form.start_windows', fn (): array => [
            'immediately' => 'في أقرب وقت',
            'within_month' => 'خلال شهر',
            'within_quarter' => 'خلال ثلاثة شهور',
            'planning' => 'ما زلت أخطط',
        ]);
    }
};

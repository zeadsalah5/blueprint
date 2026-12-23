<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Defaults for the quote wizard.
 *
 * **Uploads start switched off.** This host cannot scan a file — a scanner is
 * a subprocess and `proc_open` is disabled (ADR 19, and see `FileScanner`) —
 * so the safe default is not to accept photographs from strangers until
 * somebody decides to, having read the warning the admin screen shows. The
 * board's upload step simply does not appear while this is false.
 *
 * The budget bands are **the visitor's figure, not ours**. They say what
 * someone is willing to spend; the company quotes nothing here. Inventing a
 * price would break the brand rules, but asking someone their budget does not.
 *
 * Figures are integer piasters: 200_000_00 is EGP 200,000.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('quote_form.uploads_enabled', false);
        $this->migrator->add('quote_form.upload_max_kb', 5120);
        $this->migrator->add('quote_form.upload_extensions', ['jpg', 'jpeg', 'png', 'webp']);

        // Lower bounds only, ascending; the last one is the open-ended band.
        // See the property's comment for why both ends are not stored.
        $this->migrator->add('quote_form.budget_bands', [
            0,
            200_000_00,
            500_000_00,
            1_000_000_00,
            2_000_000_00,
        ]);

        $this->migrator->add('quote_form.start_windows', [
            'immediately' => 'في أقرب وقت',
            'within_month' => 'خلال شهر',
            'within_quarter' => 'خلال ثلاثة شهور',
            'planning' => 'ما زلت أخطط',
        ]);

        // The phone is what the company actually calls; an email is a nice to
        // have and making it required loses leads for nothing.
        $this->migrator->add('quote_form.require_email', false);
        $this->migrator->add('quote_form.require_size', false);

        $this->migrator->add('quote_form.consent_policy_version', '2026-12-23');
    }

    public function down(): void
    {
        foreach ([
            'uploads_enabled', 'upload_max_kb', 'upload_extensions', 'budget_bands',
            'start_windows', 'require_email', 'require_size', 'consent_policy_version',
        ] as $property) {
            $this->migrator->delete("quote_form.{$property}");
        }
    }
};

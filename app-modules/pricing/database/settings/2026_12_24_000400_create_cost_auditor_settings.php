<?php

declare(strict_types=1);

use Finishing\Pricing\Support\AuditorRates;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $rates = AuditorRates::fromFile();

        $this->migrator->add('cost_auditor.rates', $rates->values);
        $this->migrator->add('cost_auditor.last_updated', $rates->lastUpdated);
    }

    public function down(): void
    {
        $this->migrator->delete('cost_auditor.rates');
        $this->migrator->delete('cost_auditor.last_updated');
    }
};

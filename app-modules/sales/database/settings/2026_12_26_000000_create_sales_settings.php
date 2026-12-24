<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('sales.validity_days', 14);
        $this->migrator->add('sales.tax_rate', 0);

        // Both empty on purpose: the wording and the schedule are the owner's.
        $this->migrator->add('sales.contract_body', '');
        $this->migrator->add('sales.milestones', []);
    }
};

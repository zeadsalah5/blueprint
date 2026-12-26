<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('payments.due_days', 7);

        // The owner's to fill in. Nothing about a bank account is ever guessed.
        foreach (['bank_name', 'account_name', 'account_number', 'iban', 'instapay', 'instructions', 'tax_number'] as $key) {
            $this->migrator->add('payments.'.$key, null);
        }
    }
};

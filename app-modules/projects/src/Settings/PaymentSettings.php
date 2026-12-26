<?php

declare(strict_types=1);

namespace Finishing\Projects\Settings;

use Spatie\LaravelSettings\Settings;

/** How long a customer has to pay, and where the money goes. */
class PaymentSettings extends Settings
{
    public int $due_days;

    public ?string $bank_name;

    public ?string $account_name;

    public ?string $account_number;

    public ?string $iban;

    public ?string $instapay;

    /** Anything else the customer should know, such as where cash is handed over. */
    public ?string $instructions;

    /** Printed on a payment request where the company has one. */
    public ?string $tax_number;

    public static function group(): string
    {
        return 'payments';
    }

    /**
     * What the customer is told, in the order it is shown. Only what was filled in.
     *
     * @return array<string, string>
     */
    public function ways(): array
    {
        $ways = [];

        foreach (['bank_name', 'account_name', 'account_number', 'iban', 'instapay'] as $key) {
            if (filled($this->{$key})) {
                $ways[$key] = (string) $this->{$key};
            }
        }

        return $ways;
    }

    public function canBePaid(): bool
    {
        return filled($this->account_number) || filled($this->iban) || filled($this->instapay) || filled($this->instructions);
    }
}

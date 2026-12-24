<?php

declare(strict_types=1);

namespace Finishing\Identity\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Identity\Data\FoundCustomer;
use Finishing\Identity\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * The customer with this phone, or a new one.
 *
 * The phone decides. Two people sharing an email are not merged, because that
 * would show one of them the other's contracts; the new one goes without it
 * and staff are told.
 */
final class FindOrCreateCustomer implements Action
{
    public function handle(string $name, string $phone, ?string $email): FoundCustomer
    {
        return DB::transaction(static function () use ($name, $phone, $email): FoundCustomer {
            // Deleted ones too: the phone is unique across them all.
            $customer = Customer::query()->withTrashed()->where('phone', $phone)->lockForUpdate()->first();
            $wantsEmail = $email !== null && $email !== '' && ($customer === null || $customer->email === null);
            $taken = $wantsEmail && Customer::query()->withTrashed()->where('email', $email)->exists();

            if ($customer === null) {
                $customer = Customer::query()->create(['name' => $name, 'phone' => $phone, 'email' => $wantsEmail && ! $taken ? $email : null, 'is_active' => true]);

                activity()->performedOn($customer)->event('customer.created')->log('تسجيل عميل جديد');

                return new FoundCustomer($customer, $taken);
            }

            if ($customer->trashed()) {
                $customer->restore();
            }

            if ($wantsEmail && ! $taken) {
                $customer->update(['email' => $email]);
            }

            return new FoundCustomer($customer, $taken);
        });
    }
}

<?php

declare(strict_types=1);

namespace Finishing\Identity\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Identity\Exceptions\CustomerEmailTaken;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\CustomerLoginCode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Corrects the address a customer's sign-in codes go to.
 *
 * Whoever reads that address can open the portal, so everything the old one
 * gave is taken back: waiting codes, "remember me" and open sessions.
 */
final class ChangeCustomerEmail implements Action
{
    public function handle(Customer $customer, string $email): void
    {
        $email = Str::lower(trim($email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('That is not an email address.');
        }

        if ($customer->email !== null && Str::lower($customer->email) === $email) {
            return;
        }

        try {
            DB::transaction(static function () use ($customer, $email): void {
                $customer->forceFill(['email' => $email, 'email_verified_at' => null, 'remember_token' => Str::random(60)])->save();
                CustomerLoginCode::query()->where('customer_id', $customer->id)->delete();

                // Not the addresses: the log is read by people who need neither.
                activity()->performedOn($customer)->event('customer.email_changed')->log('تغيير إيميل عميل');
            });
        } catch (UniqueConstraintViolationException) {
            $customer->refresh();

            throw new CustomerEmailTaken('Another customer has this address.');
        }
    }
}

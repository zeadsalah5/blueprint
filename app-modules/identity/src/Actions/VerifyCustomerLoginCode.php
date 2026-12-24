<?php

declare(strict_types=1);

namespace Finishing\Identity\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Identity\Exceptions\LoginCodeRefused;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\CustomerLoginCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use SensitiveParameter;

/** Finds the customer a code belongs to, and uses the code up. */
final class VerifyCustomerLoginCode implements Action
{
    public const int ATTEMPTS = 5;

    private const int PER_IP = 30;

    private const int WINDOW = 900;

    public function handle(string $phone, #[SensitiveParameter] string $code, string $ip): Customer
    {
        $key = 'login-code:verify:'.$ip;

        if (RateLimiter::tooManyAttempts($key, self::PER_IP)) {
            throw LoginCodeRefused::tooMany(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, self::WINDOW);

        // Refused after the transaction, never inside it: rolling back would
        // give the guesser the attempt back.
        $customer = DB::transaction(fn (): ?Customer => $this->use($phone, $code));

        if ($customer === null) {
            throw LoginCodeRefused::wrong();
        }

        RateLimiter::clear($key);

        return $customer;
    }

    private function use(string $phone, #[SensitiveParameter] string $code): ?Customer
    {
        $customer = Customer::query()->where('phone', $phone)->where('is_active', true)->first();

        if ($customer === null) {
            return null;
        }

        // Locked, so two guesses at once cannot share one attempt.
        $row = CustomerLoginCode::query()
            ->where('customer_id', $customer->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', self::ATTEMPTS)
            ->lockForUpdate()
            ->first();

        if ($row === null) {
            return null;
        }

        if (! Hash::check($code, $row->code_hash)) {
            $row->increment('attempts');

            return null;
        }

        $row->forceFill(['used_at' => now()])->save();

        // The code went to that address, so having it proves the address.
        if ($customer->email_verified_at === null) {
            $customer->forceFill(['email_verified_at' => now()])->save();
        }

        activity()->causedBy($customer)->performedOn($customer)
            ->event('identity.customer_signed_in')->log('دخول عميل للبوابة');

        return $customer;
    }
}

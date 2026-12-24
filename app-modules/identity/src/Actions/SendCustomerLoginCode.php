<?php

declare(strict_types=1);

namespace Finishing\Identity\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Identity\Contracts\CustomerCodeSender;
use Finishing\Identity\Exceptions\LoginCodeRefused;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\CustomerLoginCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sends a customer a code to sign in with.
 *
 * It returns nothing, and is refused for a stranger's number exactly when it
 * would be for a customer's. Who the company works for is not something a
 * sign-in page may give away.
 */
final class SendCustomerLoginCode implements Action
{
    public const int MINUTES = 10;

    private const int PER_PHONE = 3;

    private const int PER_IP = 20;

    private const int WINDOW = 900;

    public function __construct(private readonly CustomerCodeSender $sender) {}

    public function handle(string $phone, string $ip): void
    {
        $this->limit('login-code:phone:'.hash('sha256', $phone), self::PER_PHONE);
        $this->limit('login-code:ip:'.$ip, self::PER_IP);

        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
        // Hashed for a stranger too: it is the slow part, and would be missed.
        $hash = Hash::make($code);

        $customer = Customer::query()->where('phone', $phone)->where('is_active', true)->first();

        if ($customer === null || ! $this->sender->canReach($customer)) {
            return;
        }

        DB::transaction(function () use ($customer, $hash): void {
            // The newest code is the only one that works.
            CustomerLoginCode::query()->where('customer_id', $customer->id)->delete();
            CustomerLoginCode::query()->create([
                'customer_id' => $customer->id,
                'code_hash' => $hash,
                'expires_at' => now()->addMinutes(self::MINUTES),
            ]);
        });

        $this->sender->send($customer, $code);
    }

    private function limit(string $key, int $times): void
    {
        if (RateLimiter::tooManyAttempts($key, $times)) {
            throw LoginCodeRefused::tooMany(RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, self::WINDOW);
    }
}

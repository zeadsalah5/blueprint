<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Exceptions\ContractRefused;
use Finishing\Sales\Mail\SignatureCodeMail;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\SignatureCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails a one-time code to the address on the contract, and to no other.
 *
 * Sent at once and not through the queue: the customer is waiting for it, the
 * queue runs once a minute, and a queued job would keep the code in a table.
 */
final class SendSignatureCode implements Action
{
    public function handle(Contract $contract): SignatureCode
    {
        $code = str_pad((string) random_int(0, 10 ** SignatureCode::DIGITS - 1), SignatureCode::DIGITS, '0', STR_PAD_LEFT);

        $row = DB::transaction(static function () use ($contract, $code): SignatureCode {
            $locked = Contract::query()->whereKey($contract->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== ContractStatus::AwaitingSignature) {
                throw new ContractRefused(ContractProblem::NotOpen);
            }

            if ($locked->isExpired()) {
                throw new ContractRefused(ContractProblem::Expired);
            }

            if ($locked->codes()->where('created_at', '>', now()->subMinute())->exists()) {
                throw new ContractRefused(ContractProblem::CodeTooSoon);
            }

            if ($locked->codes()->where('created_at', '>', now()->subHour())->count() >= SignatureCode::MAX_PER_HOUR) {
                throw new ContractRefused(ContractProblem::CodeTooMany);
            }

            // Only the newest code works.
            $locked->codes()->where('expires_at', '>', now())->update(['expires_at' => now()]);

            return $locked->codes()->create([
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(SignatureCode::MINUTES),
            ]);
        });

        try {
            Mail::to($contract->customer_email)->locale($contract->quotation->locale)->send(new SignatureCodeMail($contract, $code));
        } catch (Throwable $failure) {
            report($failure);
            $row->delete();

            throw new ContractRefused(ContractProblem::CodeNotSent);
        }

        return $row;
    }
}

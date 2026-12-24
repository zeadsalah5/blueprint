<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Exceptions\ContractRefused;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\SignatureCode;
use Illuminate\Support\Facades\Hash;

/** Spends one attempt, then compares. In that order, so guesses sent side by side are all counted. */
final class CodeCheck
{
    public function pass(Contract $contract, string $code): SignatureCode
    {
        $row = $contract->codes()->latest('id')->first();

        $spent = $row === null ? 0 : SignatureCode::query()->whereKey($row->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', SignatureCode::MAX_ATTEMPTS)
            ->increment('attempts');

        if ($row === null || $spent !== 1) {
            throw new ContractRefused(ContractProblem::CodeDead);
        }

        if (! Hash::check(trim($code), $row->code_hash)) {
            throw new ContractRefused(ContractProblem::CodeWrong);
        }

        return $row;
    }
}

<?php

declare(strict_types=1);

namespace Finishing\Sales\Actions;

use Finishing\Core\Actions\Action;
use Finishing\Core\Settings\CompanySettings;
use Finishing\Core\ValueObjects\Money;
use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Exceptions\ContractRefused;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\QuotationResponse;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Settings\SalesSettings;
use Finishing\Sales\Support\Amount;
use Finishing\Sales\Support\ContractFingerprint;
use Finishing\Sales\Support\ContractText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Writes the contract for an accepted version, from the owner's wording and payment schedule. */
final class IssueContract implements Action
{
    public function __construct(
        private readonly SalesSettings $settings,
        private readonly CompanySettings $company,
    ) {}

    public function handle(QuotationVersion $version, QuotationResponse $response): Contract
    {
        $quotation = $version->quotation;

        if (! $this->settings->hasContract() || $quotation->customer_email === null) {
            throw new ContractRefused(ContractProblem::NotReady);
        }

        return DB::transaction(function () use ($quotation, $version, $response): Contract {
            $contract = Contract::query()->create([
                // As with quotations, the number comes from the row.
                'reference' => Str::random(20),
                'quotation_id' => $quotation->id,
                'quotation_version_id' => $version->id,
                'quotation_response_id' => $response->id,
                'status' => ContractStatus::AwaitingSignature,
                'customer_name' => $quotation->customer_name,
                'customer_phone' => $quotation->customer_phone,
                'customer_email' => $quotation->customer_email,
                'body' => '',
                'total' => $response->total,
                'fingerprint' => '',
                'expires_at' => now('Africa/Cairo')->addDays($this->settings->validity_days)->endOfDay()->utc(),
            ]);

            $this->milestones($contract);

            $contract->reference = sprintf('C-%s-%05d', now('Africa/Cairo')->format('y'), $contract->id);
            $contract->body = ContractText::fill($this->settings->contract_body, [
                'رقم_العقد' => $contract->reference,
                'رقم_العرض' => $quotation->reference,
                'التاريخ' => now('Africa/Cairo')->settings(['locale' => 'ar'])->translatedFormat('j F Y'),
                'اسم_الشركة' => trim((string) ($this->company->name['ar'] ?? '')),
                'اسم_العميل' => $contract->customer_name,
                'موبايل_العميل' => $contract->customer_phone,
                'ايميل_العميل' => $contract->customer_email,
                'الإجمالي' => Amount::text($contract->total, 'ar'),
            ]);
            $contract->fingerprint = ContractFingerprint::of($contract);
            $contract->save();

            activity()->performedOn($contract)->event('contract.issued')
                ->withProperties(['reference' => $contract->reference, 'quotation' => $quotation->reference, 'total' => $contract->total])
                ->log('إصدار عقد');

            return $contract;
        });
    }

    /** The last payment takes what rounding leaves, so they always add up to the total. */
    private function milestones(Contract $contract): void
    {
        $left = $contract->total;
        $last = count($this->settings->milestones) - 1;

        foreach (array_values($this->settings->milestones) as $i => $row) {
            $amount = $i === $last ? $left : Money::fromPiasters($contract->total)->percentage($row['percent'])->piasters;
            $left -= $amount;
            $contract->milestones()->create(['name' => $row['name'], 'percent' => $row['percent'], 'amount' => $amount, 'sort' => $i]);
        }
    }
}

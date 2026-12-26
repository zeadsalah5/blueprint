<?php

declare(strict_types=1);

namespace Finishing\Sales\Support;

use Finishing\Sales\Actions\AddContractAddendum;
use Finishing\Sales\Actions\RenderContractPdf;
use Finishing\Sales\Actions\RenderQuotationPdf;
use Finishing\Sales\Contracts\SignedContracts;
use Finishing\Sales\Data\ExtraWork;
use Finishing\Sales\Data\SignedContractData;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Models\ContractMilestone;

final class ContractBook implements SignedContracts
{
    public function __construct(
        private readonly AddContractAddendum $add,
        private readonly RenderContractPdf $contract,
        private readonly RenderQuotationPdf $quotation,
    ) {}

    public function find(int $contractId): ?SignedContractData
    {
        $contract = $this->signed($contractId);

        return $contract === null ? null : new SignedContractData(
            reference: $contract->reference,
            signedTotal: $contract->total,
            extras: (int) $contract->addenda()->sum('amount'),
            payments: array_values($contract->payments->map(static fn (ContractMilestone $row): array => [
                'ulid' => $row->ulid, 'name' => $row->name, 'amount' => $row->amount, 'extra' => $row->addendum_id !== null,
                'tax_rate' => $row->addendum_id === null ? $contract->version->tax_rate : null,
            ])->all()),
        );
    }

    public function add(int $contractId, ExtraWork $work): void
    {
        $this->add->handle(Contract::query()->findOrFail($contractId), $work);
    }

    public function contractPdf(int $contractId): ?string
    {
        $contract = $this->signed($contractId);

        return $contract === null ? null : $this->contract->handle($contract);
    }

    public function quotationPdf(int $contractId): ?string
    {
        $contract = $this->signed($contractId);

        return $contract === null ? null : $this->quotation->handle($contract->version);
    }

    private function signed(int $contractId): ?Contract
    {
        return Contract::query()->whereKey($contractId)->where('status', ContractStatus::Signed)->first();
    }
}

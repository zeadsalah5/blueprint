<?php

declare(strict_types=1);

namespace Finishing\Sales\Livewire;

use Finishing\Sales\Actions\CalculateQuotationTotal;
use Finishing\Sales\Actions\RenderContractPdf;
use Finishing\Sales\Actions\SendSignatureCode;
use Finishing\Sales\Actions\SignContract;
use Finishing\Sales\Data\SignatureInput;
use Finishing\Sales\Enums\ContractProblem;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Exceptions\ContractRefused;
use Finishing\Sales\Models\Contract;
use Finishing\Sales\Support\QuotationVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reading the contract, the code by email, and the signature. */
class ContractPage extends Component
{
    #[Locked]
    public int $contractId;

    /** Of what is on screen, so nothing else can be signed. */
    #[Locked]
    public string $fingerprint;

    #[Locked]
    public bool $codeSent = false;

    public string $name = '';

    public string $code = '';

    public string $drawing = '';

    public bool $agreed = false;

    public function boot(QuotationVisibility $visibility): void
    {
        abort_unless($visibility->isPublic(), 404);
    }

    public function mount(Contract $contract): void
    {
        $this->contractId = $contract->id;
        $this->fingerprint = $contract->fingerprint;
        $this->name = $contract->customer_name;
    }

    public function sendCode(SendSignatureCode $send): void
    {
        $this->resetErrorBag();
        $this->validate([
            'agreed' => ['accepted'],
            'name' => ['required', 'string', 'max:120'],
            'drawing' => ['required', 'string'],
        ], $this->messages());

        try {
            $send->handle($this->contract());
            $this->codeSent = true;
            $this->code = '';
        } catch (ContractRefused $refused) {
            // Asked again too soon: the last code still works, so keep the box open.
            $this->codeSent = $this->codeSent || $refused->problem === ContractProblem::CodeTooSoon;
            $this->addError('code', $refused->problem->message());
        }
    }

    public function sign(SignContract $sign): void
    {
        $this->resetErrorBag();
        $this->validate([
            'agreed' => ['accepted'],
            'name' => ['required', 'string', 'max:120'],
            'drawing' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ], $this->messages());

        try {
            $sign->handle($this->contract(), new SignatureInput(
                name: $this->name,
                drawing: $this->drawing,
                code: $this->code,
                fingerprint: $this->fingerprint,
                ip: request()->ip(),
                userAgent: request()->userAgent(),
            ));
            $this->reset('drawing', 'code', 'codeSent');
        } catch (ContractRefused $refused) {
            $this->addError($refused->problem === ContractProblem::DrawingMissing ? 'drawing' : 'code', $refused->problem->message());
        }
    }

    public function download(RenderContractPdf $pdf): ?StreamedResponse
    {
        $limiter = 'quotation-pdf:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiter, 10)) {
            $this->addError('form', (string) __('calc.tooMany'));

            return null;
        }

        RateLimiter::hit($limiter);
        $contract = $this->contract();

        return response()->streamDownload(
            static function () use ($pdf, $contract): void {
                echo $pdf->handle($contract);
            },
            RenderContractPdf::fileName($contract),
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function render(CalculateQuotationTotal $totals): View
    {
        $contract = $this->contract();

        return view('livewire.contract-page', [
            'contract' => $contract,
            'totals' => $totals->handle($contract->version, $contract->response->choiceMap()),
            'open' => $contract->status === ContractStatus::AwaitingSignature && ! $contract->isExpired(),
            'maskedEmail' => self::mask($contract->customer_email),
        ]);
    }

    /** `a•••@gmail.com`: enough to know which mailbox, not enough to learn it from the link. */
    private static function mask(string $email): string
    {
        return mb_substr($email, 0, 1).'•••'.strstr($email, '@');
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'agreed.accepted' => (string) __('contract.mustAgree'),
            'name.required' => ContractProblem::NameMissing->message(),
            'drawing.required' => ContractProblem::DrawingMissing->message(),
            'code.required' => (string) __('contract.codeDigits'),
            'code.digits' => (string) __('contract.codeDigits'),
        ];
    }

    private function contract(): Contract
    {
        return Contract::query()->with(['quotation', 'milestones', 'signature', 'response', 'version.sections.items.options'])->findOrFail($this->contractId);
    }
}

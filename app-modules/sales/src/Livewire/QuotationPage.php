<?php

declare(strict_types=1);

namespace Finishing\Sales\Livewire;

use Finishing\Sales\Actions\AcceptQuotation;
use Finishing\Sales\Actions\CalculateQuotationTotal;
use Finishing\Sales\Actions\RejectQuotation;
use Finishing\Sales\Actions\RenderQuotationPdf;
use Finishing\Sales\Actions\RequestQuotationChanges;
use Finishing\Sales\Enums\QuotationProblem;
use Finishing\Sales\Enums\QuotationStatus;
use Finishing\Sales\Exceptions\ContractRefused;
use Finishing\Sales\Exceptions\QuotationRefused;
use Finishing\Sales\Models\QuotationVersion;
use Finishing\Sales\Support\QuotationLink;
use Finishing\Sales\Support\QuotationVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The offer the customer can change the materials of, then answer. */
class QuotationPage extends Component
{
    #[Locked]
    public int $versionId;

    /** @var array<string, string> option ULID by item ULID */
    public array $choices = [];

    /** Which answer is being written: accept, changes, reject, or none. */
    public string $panel = '';

    public string $message = '';

    /** On every request: switching the feature off must close an open tab too. */
    public function boot(QuotationVisibility $visibility): void
    {
        abort_unless($visibility->isPublic(), 404);
    }

    public function mount(QuotationVersion $version, CalculateQuotationTotal $totals): void
    {
        $this->versionId = $version->id;
        $this->choices = $totals->handle($version, $version->response?->choiceMap() ?? [])->choices;
    }

    public function open(string $panel): void
    {
        $this->resetErrorBag();
        $this->panel = in_array($panel, ['accept', 'changes', 'reject'], true) ? $panel : '';
    }

    public function accept(AcceptQuotation $accept): void
    {
        $version = $this->version();

        try {
            $this->answer(fn () => $accept->handle($version, $this->choices, request()->ip()));
        } catch (ContractRefused $refused) {
            $this->addError('form', $refused->problem->message());
        }

        // The same address now shows the contract.
        if ($this->getErrorBag()->isEmpty()) {
            $this->redirect(QuotationLink::for($version->quotation));
        }
    }

    public function send(RequestQuotationChanges $changes, RejectQuotation $reject): void
    {
        $this->validate(['message' => ['required', 'string', 'max:2000']], attributes: ['message' => (string) __('quotation.message')]);

        $this->answer(fn () => $this->panel === 'reject'
            ? $reject->handle($this->version(), $this->message, $this->choices, request()->ip())
            : $changes->handle($this->version(), $this->message, $this->choices, request()->ip()));
    }

    public function download(RenderQuotationPdf $pdf): ?StreamedResponse
    {
        $limiter = 'quotation-pdf:'.request()->ip();

        // A PDF is seconds of work on a shared server.
        if (RateLimiter::tooManyAttempts($limiter, 10)) {
            $this->addError('form', (string) __('calc.tooMany'));

            return null;
        }

        RateLimiter::hit($limiter);
        $version = $this->version();
        $choices = $this->choices;

        return response()->streamDownload(
            static function () use ($pdf, $version, $choices): void {
                echo $pdf->handle($version, $choices);
            },
            RenderQuotationPdf::fileName($version),
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function render(CalculateQuotationTotal $totals): View
    {
        $version = $this->version();

        try {
            $result = $totals->handle($version, $this->choices);
        } catch (QuotationRefused) {
            // Only a tampered request gets here. Back to the offer as sent.
            $result = $totals->handle($version);
            $this->choices = $result->choices;
        }

        $status = $version->quotation->status;
        $current = $version->quotation->sentVersion()?->is($version) === true;

        return view('livewire.quotation-page', [
            'quotation' => $version->quotation,
            'version' => $version,
            'totals' => $result,
            'status' => $status,
            'superseded' => ! $current,
            'expired' => $version->isExpired() && $status !== QuotationStatus::Accepted,
            'answerable' => $current && $status->canBeAnswered() && ! $version->isExpired(),
        ]);
    }

    private function answer(callable $record): void
    {
        try {
            $record();
            $this->reset('panel', 'message');
        } catch (QuotationRefused $refused) {
            if ($refused->problem !== QuotationProblem::ReasonMissing) {
                $this->panel = '';
            }

            $this->addError('form', $refused->problem->message());
        }
    }

    private function version(): QuotationVersion
    {
        return QuotationVersion::query()->with(['quotation', 'sections.items.options'])->findOrFail($this->versionId);
    }
}

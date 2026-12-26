<?php

declare(strict_types=1);

namespace Finishing\Projects\Livewire;

use Finishing\Identity\Models\Customer;
use Finishing\Projects\Actions\SubmitPaymentProof;
use Finishing\Projects\Enums\ProofStatus;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\PaymentMilestone;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Settings\PaymentSettings;
use Finishing\Projects\Support\CustomerPayments;
use Finishing\Projects\Support\ProjectAccess;
use Finishing\Projects\Support\ProjectBalance;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** What a customer has paid and still owes, and where they send the picture of a transfer. */
class PortalPayments extends Component
{
    use WithFileUploads {
        _startUpload as private startLivewireUpload;
    }

    public const int LIMIT_KB = 10_240;

    #[Locked]
    public string $ulid;

    /** The request a picture is being sent for. */
    #[Locked]
    public ?string $sending = null;

    public ?TemporaryUploadedFile $picture = null;

    public string $note = '';

    public function mount(Project $project): void
    {
        $this->ulid = $project->ulid;
    }

    /**
     * The upload endpoint opens only to a customer with something to pay.
     *
     * @param  array<int, mixed>  $fileInfo
     */
    public function _startUpload(string $name, array $fileInfo, bool $isMultiple): void
    {
        abort_unless($name === 'picture' && ! $isMultiple && $this->project()->paymentRequests()->unpaid()->exists(), 403);

        $this->startLivewireUpload($name, $fileInfo, $isMultiple);
    }

    public function choose(string $request): void
    {
        $this->reset('picture', 'note');
        $this->resetErrorBag();
        $this->sending = $request;
    }

    public function cancel(): void
    {
        $this->reset('picture', 'note', 'sending');
        $this->resetErrorBag();
    }

    public function send(SubmitPaymentProof $submit): void
    {
        $customer = $this->customer();
        $request = $this->project()->paymentRequests()->where('ulid', (string) $this->sending)->firstOrFail();
        $this->validate(
            ['picture' => ['required', 'file', 'max:'.self::LIMIT_KB], 'note' => ['nullable', 'string', 'max:490']],
            ['picture.*' => (string) __('portal.pay.pictureNeeded')],
        );

        if (! RateLimiter::attempt('payment-proof:'.$customer->id, 10, static fn (): bool => true, 3600)) {
            $this->addError('picture', (string) __('portal.messages.wait'));

            return;
        }

        try {
            $submit->handle($request, $customer, (string) $this->picture?->getRealPath(), $this->note);
            $this->picture?->delete();
            $this->cancel();
        } catch (ProjectRefused $refused) {
            $this->addError('picture', $refused->getMessage());
        }
    }

    public function render(PaymentSettings $settings): View
    {
        // A tab left open while the owner closes this: it empties, and does not break.
        if (! CustomerPayments::areOpen()) {
            return view('livewire.portal-payments', ['open' => false]);
        }

        $project = $this->project();
        $milestones = $project->paymentMilestones()->with(['request.payments', 'request.proofs'])->get();
        $owed = $milestones->filter(static fn (PaymentMilestone $row): bool => ($row->request?->outstanding() ?? 0) > 0);

        return view('livewire.portal-payments', [
            'open' => true,
            'balance' => ProjectBalance::of($project),
            'milestones' => $milestones,
            'owed' => $owed,
            'refused' => $owed->mapWithKeys(static fn (PaymentMilestone $row): array => [
                $row->ulid => $row->request?->proofs->sortByDesc('id')->first(),
            ])->filter(static fn ($proof): bool => $proof?->status === ProofStatus::Rejected),
            'payments' => $project->payments()->latest('id')->get(),
            'ways' => $settings->ways(),
            'instructions' => $settings->instructions,
        ]);
    }

    private function customer(): Customer
    {
        return ProjectAccess::customer() ?? abort(404);
    }

    private function project(): Project
    {
        abort_unless(CustomerPayments::areOpen(), 404);

        return Project::query()->where('customer_id', $this->customer()->id)->where('ulid', $this->ulid)->firstOrFail();
    }
}

<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Livewire;

use Finishing\Aftercare\Actions\AnswerMaintenancePrice;
use Finishing\Aftercare\Actions\CancelMaintenanceRequest;
use Finishing\Aftercare\Actions\OpenMaintenanceRequest;
use Finishing\Aftercare\Data\MaintenanceInput;
use Finishing\Aftercare\Enums\Urgency;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Aftercare\Exceptions\AftercareRefused;
use Finishing\Aftercare\Models\MaintenanceRequest;
use Finishing\Aftercare\Models\Warranty;
use Finishing\Aftercare\Support\AftercareAccess;
use Finishing\Aftercare\Support\CoverageDecision;
use Finishing\Identity\Models\Customer;
use Finishing\Projects\Contracts\ProjectDirectory;
use Finishing\Projects\Data\CustomerAnswer;
use Finishing\Projects\Data\ProjectFacts;
use Finishing\Projects\Support\ProjectAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** A customer's warranty, and the repairs they ask for. */
class PortalAftercare extends Component
{
    use WithFileUploads {
        _startUpload as private startLivewireUpload;
    }

    public const int MOST_PICTURES = 4;

    public const int LIMIT_KB = 10_240;

    /** What the form sends for something that is not on the certificate. */
    public const string OTHER = 'other';

    #[Locked]
    public int $projectId;

    /** Made when the form opens. Sending it twice opens one request. */
    #[Locked]
    public ?string $entryKey = null;

    public string $item = '';

    public string $description = '';

    public string $urgency = 'normal';

    public ?TemporaryUploadedFile $picture = null;

    /** @var array<int, TemporaryUploadedFile> */
    #[Locked]
    public array $pictures = [];

    /** The request being decided, and which way: approve, decline or cancel. */
    #[Locked]
    public ?string $deciding = null;

    #[Locked]
    public string $decision = '';

    /** The price on the screen when they started deciding. */
    #[Locked]
    public int $price = 0;

    public string $reason = '';

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function start(): void
    {
        $this->clear();
        $this->entryKey = (string) Str::uuid();
    }

    public function clear(): void
    {
        $this->reset('entryKey', 'item', 'description', 'urgency', 'picture', 'pictures', 'deciding', 'decision', 'price', 'reason');
        $this->resetErrorBag();
    }

    /**
     * The upload endpoint opens only to a customer filling in the form.
     *
     * @param  array<int, mixed>  $fileInfo
     */
    public function _startUpload(string $name, array $fileInfo, bool $isMultiple): void
    {
        abort_unless($name === 'picture' && ! $isMultiple && $this->entryKey !== null && count($this->pictures) < self::MOST_PICTURES
            && $this->project()->handedOverOn !== null, 403);

        $this->startLivewireUpload($name, $fileInfo, $isMultiple);
    }

    /** One at a time, so no single upload is larger than the server takes. */
    public function updatedPicture(): void
    {
        $this->validate(['picture' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::LIMIT_KB]], ['picture.*' => (string) __('aftercare.problem.unreadable')]);

        if ($this->picture !== null && count($this->pictures) < self::MOST_PICTURES) {
            $this->pictures[] = $this->picture;
        }

        $this->picture = null;
    }

    public function removePicture(int $index): void
    {
        if (isset($this->pictures[$index])) {
            $this->pictures[$index]->delete();
            unset($this->pictures[$index]);
            $this->pictures = array_values($this->pictures);
        }
    }

    public function send(OpenMaintenanceRequest $open): void
    {
        $customer = $this->customer();
        abort_if($this->entryKey === null, 403);
        $this->validate([
            'item' => ['required', 'string', 'max:26'],
            'description' => ['required', 'string', 'max:2000'],
            'urgency' => ['required', Rule::enum(Urgency::class)],
        ], ['item.*' => (string) __('aftercare.chooseItem'), 'description.*' => (string) __('aftercare.describe')]);

        if (! RateLimiter::attempt('maintenance:'.$customer->id, 10, static fn (): bool => true, 3600)) {
            $this->addError('form', (string) __('portal.messages.wait'));

            return;
        }

        try {
            $open->handle(new MaintenanceInput(
                entryKey: $this->entryKey,
                projectId: $this->projectId,
                item: $this->item === self::OTHER ? null : $this->item,
                description: $this->description,
                urgency: Urgency::from($this->urgency),
                pictures: array_values(array_map(static fn (TemporaryUploadedFile $file): string => (string) $file->getRealPath(), $this->pictures)),
            ), $customer);
            array_map(static fn (TemporaryUploadedFile $file) => $file->delete(), $this->pictures);
            $this->clear();
        } catch (AftercareRefused $refused) {
            $this->addError('form', $refused->getMessage());
        }
    }

    public function decide(string $request, string $decision): void
    {
        abort_unless(in_array($decision, ['approve', 'decline', 'cancel'], true), 404);
        $this->clear();
        $this->deciding = $request;
        $this->decision = $decision;
        $this->price = (int) $this->request()->price;
    }

    public function confirm(AnswerMaintenancePrice $answer, CancelMaintenanceRequest $cancel): void
    {
        $this->validate(['reason' => ['nullable', 'string', 'max:490']]);
        $request = $this->request();
        $customer = $this->customer();

        try {
            $this->decision === 'cancel'
                ? $cancel->handle($request, $customer, $this->reason)
                : $answer->handle($request, new CustomerAnswer($customer, request()->ip(), request()->userAgent()), $this->price, $this->decision === 'approve', $this->reason);
            $this->clear();
        } catch (AftercareRefused $refused) {
            $this->addError('decision', $refused->getMessage());
        }
    }

    public function render(): View
    {
        // A tab left open while the owner closes this: it empties, and does not break.
        if (! AftercareAccess::isOpen()) {
            return view('livewire.portal-aftercare', ['open' => false]);
        }

        $project = $this->project();
        $warranty = Warranty::query()->where('standing_for', $project->id)->where('status', WarrantyStatus::Issued)->with('items')->first();
        $requests = MaintenanceRequest::query()->where('project_id', $project->id)->where('customer_id', $project->customerId)
            ->with(['photos', 'visit', 'visits.photos'])->latest('id')->get();
        $today = now('Africa/Cairo');

        return view('livewire.portal-aftercare', [
            'open' => $project->handedOverOn !== null || $warranty !== null || $requests->isNotEmpty(),
            'canAsk' => $project->handedOverOn !== null,
            'project' => $project,
            'warranty' => $warranty,
            'today' => $today,
            'requests' => $requests,
            'chosen' => $this->item === '' ? null : CoverageDecision::make($warranty, $warranty?->items->firstWhere('ulid', $this->item), $today),
        ]);
    }

    private function customer(): Customer
    {
        return ProjectAccess::customer() ?? abort(404);
    }

    private function project(): ProjectFacts
    {
        $project = app(ProjectDirectory::class)->find($this->projectId);
        abort_unless(AftercareAccess::isOpen() && $project !== null && $project->customerId === $this->customer()->id, 404);

        return $project;
    }

    private function request(): MaintenanceRequest
    {
        return MaintenanceRequest::query()->where('project_id', $this->project()->id)->where('customer_id', $this->customer()->id)
            ->where('ulid', (string) $this->deciding)->firstOrFail();
    }
}

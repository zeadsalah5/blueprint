<?php

declare(strict_types=1);

namespace Finishing\Projects\Livewire;

use Finishing\Core\Contracts\RealtimeChannel;
use Finishing\Identity\Models\Customer;
use Finishing\Projects\Actions\ApproveChangeOrder;
use Finishing\Projects\Actions\MarkMessagesRead;
use Finishing\Projects\Actions\PostMessage;
use Finishing\Projects\Actions\RejectChangeOrder;
use Finishing\Projects\Data\CustomerAnswer;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Finishing\Projects\Exceptions\ProjectRefused;
use Finishing\Projects\Models\ChangeOrder;
use Finishing\Projects\Models\Project;
use Finishing\Projects\Support\ProjectAccess;
use Finishing\Sales\Contracts\SignedContracts;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One project as its customer follows it. */
class PortalProject extends Component
{
    private const int DAYS = 7;

    private const int MESSAGES = 50;

    #[Locked]
    public string $ulid;

    #[Locked]
    public int $cursor = 0;

    #[Locked]
    public int $reports = self::DAYS;

    /** The change order being decided, and which way. */
    #[Locked]
    public ?string $deciding = null;

    #[Locked]
    public bool $approving = true;

    public string $reason = '';

    public string $message = '';

    public function mount(Project $project, RealtimeChannel $live): void
    {
        $this->ulid = $project->ulid;
        // Before anything is read, so what changes meanwhile is heard and not missed.
        $this->cursor = $live->cursor('project.'.$project->ulid);
    }

    public function more(): void
    {
        $this->reports += self::DAYS;
    }

    public function decide(string $order, bool $approve): void
    {
        $this->resetErrorBag();
        $this->deciding = $order;
        $this->approving = $approve;
        $this->reason = '';
    }

    public function cancel(): void
    {
        $this->deciding = null;
    }

    public function confirm(ApproveChangeOrder $approve, RejectChangeOrder $reject): void
    {
        $order = $this->project()->changeOrders()->where('ulid', (string) $this->deciding)->firstOrFail();
        $answer = new CustomerAnswer($this->customer(), request()->ip(), request()->userAgent());
        $this->validate(['reason' => ['nullable', 'string', 'max:1000']]);

        try {
            $this->approving
                ? $approve->handle($order, $answer)
                : $reject->handle($order, $answer, trim($this->reason) === '' ? null : trim($this->reason));
            $this->deciding = null;
        } catch (ProjectRefused $refused) {
            $this->addError('order', $refused->getMessage());
        }
    }

    public function send(PostMessage $post): void
    {
        $this->validate(['message' => ['required', 'string', 'max:2000']], ['message.*' => (string) __('portal.problem.empty')]);
        $customer = $this->customer();

        if (! RateLimiter::attempt('portal-message:'.$customer->id, 20, static fn (): bool => true, 600)) {
            $this->addError('message', (string) __('portal.messages.wait'));

            return;
        }

        $post->handle($this->project(), $customer, $this->message);
        $this->message = '';
    }

    public function render(SignedContracts $contracts, MarkMessagesRead $read, RealtimeChannel $live): View
    {
        $project = $this->project()->load(['phases', 'area', 'manager']);
        $read->handle($project, byCustomer: true);

        // One more than shown, to know whether there is anything older.
        $reports = $project->reports()
            ->where(static fn (Builder $query) => $query->whereNotNull('note')->orWhereHas('photos', static fn (Builder $photos) => $photos->whereNull('hidden_at')))
            ->with(['photos' => static fn ($photos) => $photos->whereNull('hidden_at')])
            ->orderByDesc('day')->orderByDesc('id')->limit($this->reports + 1)->get();
        $orders = $project->changeOrders()->where('status', '!=', ChangeOrderStatus::Withdrawn)->latest('id')->get();

        return view('livewire.portal-project', [
            'project' => $project,
            'days' => $reports->take($this->reports)->groupBy(static fn ($report): string => $report->day->toDateString()),
            'hasMore' => $reports->count() > $this->reports,
            'waiting' => $orders->filter(static fn (ChangeOrder $order): bool => $order->status === ChangeOrderStatus::Proposed),
            'answered' => $orders->reject(static fn (ChangeOrder $order): bool => $order->status === ChangeOrderStatus::Proposed),
            'contract' => $contracts->find($project->contract_id),
            'messages' => $project->messages()->with('user')->latest('id')->limit(self::MESSAGES)->get()->reverse(),
            'wait' => $live->pollInterval(),
        ]);
    }

    /** Asked for again on every request: a signed-out tab must not go on working. */
    private function customer(): Customer
    {
        return ProjectAccess::customer() ?? abort(404);
    }

    private function project(): Project
    {
        return Project::query()->where('customer_id', $this->customer()->id)->where('ulid', $this->ulid)->firstOrFail();
    }
}

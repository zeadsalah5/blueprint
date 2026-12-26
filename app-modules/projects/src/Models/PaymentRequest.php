<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Projects\Enums\ProofStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Asks the customer for one payment. It is not a tax invoice, and says so. Once
 * issued it can be cancelled and never edited.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property int $project_id
 * @property int $payment_milestone_id
 * @property int|null $standing_for
 * @property Carbon $issued_on
 * @property Carbon $due_on
 * @property string $currency
 * @property int $subtotal
 * @property int|null $tax_rate
 * @property int $tax
 * @property int $total
 * @property array<string, string> $seller
 * @property array<string, string> $buyer
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 * @property Project $project
 * @property PaymentMilestone $milestone
 */
class PaymentRequest extends Model
{
    use HasUlid;

    private const array MAY_CHANGE = ['reference', 'standing_for', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'updated_at'];

    /** @var list<string> */
    protected $fillable = ['reference', 'project_id', 'payment_milestone_id', 'standing_for', 'issued_on', 'due_on', 'currency', 'subtotal',
        'tax_rate', 'tax', 'total', 'seller', 'buyer', 'issued_by', 'cancelled_at', 'cancelled_by', 'cancel_reason'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'due_on' => 'date',
            'subtotal' => 'integer',
            'tax_rate' => 'integer',
            'tax' => 'integer',
            'total' => 'integer',
            'seller' => 'array',
            'buyer' => 'array',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $request): void {
            if (array_diff(array_keys($request->getDirty()), self::MAY_CHANGE) !== []) {
                throw new LogicException('An issued payment request is never edited: cancel it and issue another.');
            }
        });

        static::deleting(static fn () => throw new LogicException('A payment request is never deleted.'));
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<PaymentMilestone, $this>
     */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(PaymentMilestone::class, 'payment_milestone_id');
    }

    /**
     * @return HasMany<PaymentRequestLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(PaymentRequestLine::class)->orderBy('sort');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<PaymentProof, $this>
     */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class);
    }

    /**
     * @return HasMany<PaymentReminder, $this>
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(PaymentReminder::class);
    }

    public function paid(): int
    {
        return (int) $this->payments->whereNull('reversed_at')->sum('amount');
    }

    /** What is still owed on it. Nothing, once it is cancelled. */
    public function outstanding(): int
    {
        return $this->cancelled_at === null ? $this->total - $this->paid() : 0;
    }

    /** From the day after the one it was due on, in Cairo. */
    public function isOverdue(): bool
    {
        return $this->outstanding() > 0 && $this->due_on->toDateString() < now('Africa/Cairo')->toDateString();
    }

    public function hasProofWaiting(): bool
    {
        return $this->proofs->contains('status', ProofStatus::Waiting);
    }

    /**
     * @param  Builder<PaymentRequest>  $query
     * @return Builder<PaymentRequest>
     */
    public function scopeStanding(Builder $query): Builder
    {
        return $query->whereNull('cancelled_at');
    }

    /**
     * Still owed something, by the same rows as outstanding().
     *
     * @param  Builder<PaymentRequest>  $query
     * @return Builder<PaymentRequest>
     */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->standing()->where('total', '>', Payment::query()->standing()
            ->whereColumn('payment_request_id', 'payment_requests.id')->selectRaw('COALESCE(SUM(amount), 0)'));
    }
}

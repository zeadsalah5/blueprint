<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\User;
use Finishing\Projects\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Money that arrived. A mistake is reversed with a reason, never edited or
 * deleted, so the receipts still add up to what happened.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property int $project_id
 * @property int $payment_request_id
 * @property string $entry_key
 * @property int $amount
 * @property PaymentMethod $method
 * @property Carbon $paid_on
 * @property string|null $bank_reference
 * @property string|null $note
 * @property Carbon|null $reversed_at
 * @property string|null $reversal_reason
 * @property Carbon $created_at
 * @property PaymentRequest $request
 * @property Project $project
 * @property-read User|null $recorder
 */
class Payment extends Model
{
    use HasUlid;

    private const array MAY_CHANGE = ['reference', 'reversed_at', 'reversed_by', 'reversal_reason', 'updated_at'];

    /** @var list<string> */
    protected $fillable = ['reference', 'project_id', 'payment_request_id', 'entry_key', 'payment_proof_id', 'amount', 'method', 'paid_on',
        'bank_reference', 'note', 'recorded_by', 'reversed_at', 'reversed_by', 'reversal_reason'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'method' => PaymentMethod::class, 'paid_on' => 'date', 'reversed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $payment): void {
            if (array_diff(array_keys($payment->getDirty()), self::MAY_CHANGE) !== []) {
                throw new LogicException('A recorded payment is never edited: reverse it and record another.');
            }
        });

        static::deleting(static fn () => throw new LogicException('A recorded payment is never deleted.'));
    }

    /**
     * @return BelongsTo<PaymentRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(PaymentRequest::class, 'payment_request_id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    public function scopeStanding(Builder $query): Builder
    {
        return $query->whereNull('reversed_at');
    }
}

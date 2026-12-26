<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Projects\Enums\ProofStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A picture of a transfer, sent by the customer. It is a claim and not money:
 * the balance moves only when finance accepts it.
 *
 * @property int $id
 * @property string $ulid
 * @property int $project_id
 * @property int $payment_request_id
 * @property int $customer_id
 * @property ProofStatus $status
 * @property string|null $note
 * @property string|null $rejection_reason
 * @property Carbon|null $reviewed_at
 * @property Carbon $created_at
 * @property PaymentRequest $request
 * @property Project $project
 */
class PaymentProof extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['ulid', 'project_id', 'payment_request_id', 'customer_id', 'status', 'note', 'reviewed_by', 'reviewed_at', 'rejection_reason'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => ProofStatus::class, 'reviewed_at' => 'datetime'];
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

    public function url(): string
    {
        return route('payment-proof', $this->ulid);
    }
}

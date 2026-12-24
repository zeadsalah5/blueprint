<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\User;
use Finishing\Projects\Enums\ChangeOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Work that is not in the contract. What was proposed is what is approved: a
 * different price is a different change order.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property int $project_id
 * @property string $title
 * @property string $description
 * @property int $amount
 * @property int $extra_days
 * @property ChangeOrderStatus $status
 * @property int|null $proposed_by
 * @property int|null $answered_by
 * @property Carbon|null $answered_at
 * @property string|null $answer_ip
 * @property string|null $rejection_reason
 * @property Carbon|null $executed_at
 * @property Carbon $created_at
 * @property Project $project
 */
class ChangeOrder extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['reference', 'project_id', 'title', 'description', 'amount', 'extra_days', 'status', 'proposed_by', 'answered_by', 'answered_at', 'answer_ip', 'answer_user_agent', 'rejection_reason', 'executed_at', 'executed_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'extra_days' => 'integer',
            'status' => ChangeOrderStatus::class,
            'answered_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $order): void {
            if ($order->isDirty(['project_id', 'title', 'description', 'amount', 'extra_days'])) {
                throw new LogicException('A proposed change order is never edited: withdraw it and make another.');
            }
        });

        static::deleting(static fn () => throw new LogicException('A change order is never deleted.'));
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
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }
}

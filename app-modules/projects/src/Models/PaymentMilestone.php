<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Projects\Enums\MilestoneState;
use Finishing\Projects\Enums\MilestoneTrigger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * One payment of the contract, and when it becomes ready to ask for. The name
 * and the amount are the contract's and are never edited here.
 *
 * @property int $id
 * @property string $ulid
 * @property int $project_id
 * @property string $contract_payment
 * @property string $name
 * @property int $amount
 * @property int|null $tax_rate
 * @property bool $is_extra
 * @property MilestoneTrigger $trigger
 * @property int|null $project_phase_id
 * @property int $sort
 * @property Project $project
 * @property-read ProjectPhase|null $phase
 * @property-read PaymentRequest|null $request
 */
class PaymentMilestone extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['project_id', 'contract_payment', 'name', 'amount', 'tax_rate', 'is_extra', 'trigger', 'project_phase_id', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'tax_rate' => 'integer', 'is_extra' => 'boolean', 'trigger' => MilestoneTrigger::class];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $milestone): void {
            if ($milestone->isDirty(['project_id', 'contract_payment', 'name', 'amount', 'tax_rate'])) {
                throw new LogicException('A payment is what the contract says it is.');
            }
        });

        static::deleting(static fn () => throw new LogicException('A payment of the contract is never deleted.'));
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<ProjectPhase, $this>
     */
    public function phase(): BelongsTo
    {
        return $this->belongsTo(ProjectPhase::class, 'project_phase_id');
    }

    /**
     * @return HasMany<PaymentRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(PaymentRequest::class);
    }

    /**
     * The one that stands. Cancelled ones are in requests().
     *
     * @return HasOne<PaymentRequest, $this>
     */
    public function request(): HasOne
    {
        return $this->hasOne(PaymentRequest::class, 'standing_for');
    }

    public function isReady(): bool
    {
        return match ($this->trigger) {
            MilestoneTrigger::AtOnce => true,
            MilestoneTrigger::Phase => $this->phase?->progress === 100,
            MilestoneTrigger::Manual => false,
        };
    }

    public function state(): MilestoneState
    {
        $request = $this->request;

        return match (true) {
            $request === null => $this->isReady() ? MilestoneState::Ready : MilestoneState::Waiting,
            $request->outstanding() === 0 => MilestoneState::Paid,
            $request->isOverdue() => MilestoneState::Overdue,
            default => MilestoneState::Requested,
        };
    }
}

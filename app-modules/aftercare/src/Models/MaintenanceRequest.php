<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Finishing\Aftercare\Enums\Coverage;
use Finishing\Aftercare\Enums\CoverageBasis;
use Finishing\Aftercare\Enums\MaintenanceStatus;
use Finishing\Aftercare\Enums\Urgency;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property string $entry_key
 * @property int $project_id
 * @property int $customer_id
 * @property int|null $warranty_item_id
 * @property string $project_reference
 * @property string $category
 * @property string $description
 * @property Urgency $urgency
 * @property MaintenanceStatus $status
 * @property Coverage $coverage
 * @property CoverageBasis $coverage_basis
 * @property string|null $coverage_reason
 * @property int|null $price
 * @property Carbon|null $priced_at
 * @property Carbon|null $answered_at
 * @property string|null $answer_ip
 * @property string|null $decline_reason
 * @property Carbon|null $solved_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 * @property Carbon $created_at
 * @property Customer $customer
 * @property MaintenanceVisit|null $visit
 */
class MaintenanceRequest extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['ulid', 'reference', 'entry_key', 'project_id', 'customer_id', 'warranty_item_id', 'project_reference', 'category',
        'description', 'urgency', 'status', 'coverage', 'coverage_basis', 'coverage_reason', 'price', 'priced_at', 'priced_by', 'answered_at',
        'answer_ip', 'answer_user_agent', 'decline_reason', 'solved_at', 'cancelled_at', 'cancel_reason'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urgency' => Urgency::class,
            'status' => MaintenanceStatus::class,
            'coverage' => Coverage::class,
            'coverage_basis' => CoverageBasis::class,
            'price' => 'integer',
            'priced_at' => 'datetime',
            'answered_at' => 'datetime',
            'solved_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return HasMany<MaintenanceVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(MaintenanceVisit::class)->orderBy('id');
    }

    /**
     * The visit still to come.
     *
     * @return HasOne<MaintenanceVisit, $this>
     */
    public function visit(): HasOne
    {
        return $this->hasOne(MaintenanceVisit::class, 'standing_for');
    }

    /**
     * The customer's own pictures of the problem.
     *
     * @return HasMany<MaintenancePhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(MaintenancePhoto::class)->whereNull('maintenance_visit_id')->orderBy('position');
    }
}

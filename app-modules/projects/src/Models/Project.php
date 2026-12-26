<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Models\Area;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\Customer;
use Finishing\Identity\Models\User;
use Finishing\Projects\Enums\ProjectStatus;
use Finishing\Projects\Policies\ProjectPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A job the company has signed for. Not `portfolio`'s showcase projects,
 * which are finished work on the public site.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property int $contract_id
 * @property string $contract_reference
 * @property int $customer_id
 * @property int|null $area_id
 * @property ProjectStatus $status
 * @property int $value
 * @property int|null $manager_id
 * @property int|null $supervisor_id
 * @property PropertyType|null $property_type
 * @property Carbon|null $planned_start
 * @property Carbon|null $planned_end
 * @property Carbon|null $started_on
 * @property Carbon|null $finished_on
 * @property-read Customer $customer
 * @property-read Area|null $area
 * @property-read User|null $manager
 */
class Project extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['reference', 'contract_id', 'contract_reference', 'customer_id', 'area_id', 'status', 'value',
        'manager_id', 'supervisor_id', 'property_type', 'planned_start', 'planned_end', 'started_on', 'finished_on'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'value' => 'integer',
            'property_type' => PropertyType::class,
            'planned_start' => 'date',
            'planned_end' => 'date',
            'started_on' => 'date',
            'finished_on' => 'date',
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
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    /**
     * @return HasMany<ProjectPhase, $this>
     */
    public function phases(): HasMany
    {
        return $this->hasMany(ProjectPhase::class)->orderBy('sort');
    }

    /**
     * @return HasMany<SiteCheckIn, $this>
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(SiteCheckIn::class);
    }

    /**
     * @return HasMany<DailyReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(DailyReport::class);
    }

    /**
     * @return HasMany<ReportPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class);
    }

    /**
     * @return HasMany<SiteIssue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(SiteIssue::class);
    }

    /**
     * @return HasMany<MaterialRequest, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(MaterialRequest::class);
    }

    /**
     * @return HasMany<ChangeOrder, $this>
     */
    public function changeOrders(): HasMany
    {
        return $this->hasMany(ChangeOrder::class);
    }

    /**
     * @return HasMany<ProjectMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ProjectMessage::class);
    }

    /**
     * @return HasMany<PaymentMilestone, $this>
     */
    public function paymentMilestones(): HasMany
    {
        return $this->hasMany(PaymentMilestone::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @return HasMany<PaymentRequest, $this>
     */
    public function paymentRequests(): HasMany
    {
        return $this->hasMany(PaymentRequest::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** The average of its phases, 0 to 100. */
    public function progress(): int
    {
        return (int) round((float) $this->phases->avg('progress'));
    }

    /**
     * What a member of staff may open in the panel: a project manager their own
     * projects, the rest of the office all of them.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return ProjectPolicy::seesAll($user) ? $query : $query->where('manager_id', $user->id);
    }

    /**
     * What a member of staff works on from the field app.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeOnSiteFor(Builder $query, User $user): Builder
    {
        return $user->isSuperAdmin()
            ? $query
            : $query->where(static fn (Builder $mine) => $mine->where('supervisor_id', $user->id)->orWhere('manager_id', $user->id));
    }
}

<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Crm\Contracts\LeadDeals;
use Finishing\Identity\Enums\StaffRole;
use Finishing\Identity\Models\User;
use Finishing\Sales\Enums\ContractStatus;
use Finishing\Sales\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One offer to one customer, across all its versions.
 *
 * The lead is an id and not a relation: it belongs to `crm`, which is asked
 * through `LeadDeals`.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property int $lead_id
 * @property string $lead_reference
 * @property QuotationStatus $status
 * @property string $customer_name
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property string $locale
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class Quotation extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'reference', 'lead_id', 'lead_reference', 'status', 'customer_name',
        'customer_phone', 'customer_email', 'locale', 'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => QuotationStatus::class];
    }

    /**
     * @return HasMany<QuotationVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(QuotationVersion::class)->orderBy('number');
    }

    /**
     * @return HasOne<QuotationVersion, $this>
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(QuotationVersion::class)->ofMany('number', 'max');
    }

    /** The version being written, if there is one. */
    public function draft(): ?QuotationVersion
    {
        return $this->versions()->whereNull('sent_at')->first();
    }

    /** The version the customer's link opens. */
    public function sentVersion(): ?QuotationVersion
    {
        return $this->versions()->whereNotNull('sent_at')->reorder('number', 'desc')->first();
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /** The one waiting for a signature or signed, if the offer was accepted. */
    public function contract(): ?Contract
    {
        return $this->contracts()->inForce()->latest('id')->first();
    }

    public function isSigned(): bool
    {
        return $this->contract()?->status === ContractStatus::Signed;
    }

    /**
     * An agent sees the quotations of their own leads, as with the leads.
     *
     * @param  Builder<covariant Model>  $query
     */
    public static function narrow(Builder $query, User $user): void
    {
        if (! self::isManager($user)) {
            $query->whereIn('lead_id', app(LeadDeals::class)->assignedTo($user->id));
        }
    }

    public static function isManager(User $user): bool
    {
        return $user->hasAnyRole([StaffRole::SuperAdmin->value, StaffRole::Admin->value, StaffRole::SalesManager->value]);
    }
}

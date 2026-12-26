<?php

declare(strict_types=1);

namespace Finishing\Crm\Models;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Casts\MoneyCast;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\ValueObjects\Money;
use Finishing\Crm\Database\Factories\LeadFactory;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\LeadStatus;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * One enquiry.
 *
 * The row keeps what the person typed, not a pointer to what they are called
 * today: see the migration's note on why the contact fields are copied even
 * when `customer_id` is set.
 *
 * Nothing here decides anything. Creating a lead, assigning it and moving it
 * through the pipeline are Actions, because each one has to happen in a
 * transaction, fire a domain event and leave an activity-log entry — and a
 * model mutator cannot promise any of that (CLAUDE.md).
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property LeadStatus $status
 * @property LeadSource $source
 * @property int|null $customer_id
 * @property int|null $assigned_to
 * @property string $name
 * @property string $phone
 * @property string|null $whatsapp
 * @property string|null $email
 * @property int|null $service_id
 * @property int|null $area_id
 * @property string|null $area_note
 * @property PropertyType|null $property_type
 * @property string|null $property_type_note
 * @property string|null $preferred_contact
 * @property int|null $size_sqm
 * @property int|null $finishing_level_id
 * @property Money|null $budget_min
 * @property Money|null $budget_max
 * @property string|null $start_window
 * @property string|null $details
 * @property string|null $landing_url
 * @property string|null $referrer_url
 * @property string|null $utm_source
 * @property string|null $utm_medium
 * @property string|null $utm_campaign
 * @property string|null $utm_term
 * @property string|null $utm_content
 * @property string|null $gclid
 * @property string|null $locale
 * @property string|null $first_touch_source
 * @property string|null $last_touch_source
 * @property Carbon|null $consented_at
 * @property string|null $consent_policy_version
 * @property string|null $consent_ip
 * @property string|null $lost_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Lead extends Model implements HasMedia
{
    /** What the customer sent with the request. */
    public const string ATTACHMENTS = 'attachments';

    /** @use HasFactory<LeadFactory> */
    use HasFactory;

    use HasUlid;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'reference', 'status', 'source', 'customer_id', 'assigned_to',
        'name', 'phone', 'whatsapp', 'email', 'preferred_contact',
        'service_id', 'area_id', 'area_note', 'property_type', 'property_type_note', 'size_sqm',
        'finishing_level_id', 'budget_min', 'budget_max', 'start_window', 'details',
        'landing_url', 'referrer_url', 'utm_source', 'utm_medium', 'utm_campaign',
        'utm_term', 'utm_content', 'gclid', 'locale',
        'first_touch_source', 'last_touch_source',
        'consented_at', 'consent_policy_version', 'consent_ip',
        'lost_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LeadStatus::class,
            'source' => LeadSource::class,
            'property_type' => PropertyType::class,
            'size_sqm' => 'integer',
            'budget_min' => MoneyCast::class,
            'budget_max' => MoneyCast::class,
            'consented_at' => 'datetime',
        ];
    }

    protected static function newFactory(): LeadFactory
    {
        return LeadFactory::new();
    }

    /**
     * The contact details are logged by name but never by value: an activity
     * log is read by more people than the lead itself, and a phone number
     * does not need to be in both.
     *
     * The status is not here because `ChangeLeadStatus` logs every move itself,
     * with the reason; listing it too put each move on the timeline twice.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['assigned_to', 'service_id', 'area_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /** Private: these are a customer's own photographs and plans. */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::ATTACHMENTS)->useDisk('local');
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Everything they asked for, in the order they chose it.
     *
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'lead_service')->withPivot('sort')->orderByPivot('sort');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<FinishingLevel, $this>
     */
    public function finishingLevel(): BelongsTo
    {
        return $this->belongsTo(FinishingLevel::class);
    }

    /**
     * The sales agent this lead belongs to, if anyone covers its area.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<LeadNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(LeadNote::class)->latest();
    }

    /**
     * @return HasMany<EngineerSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(EngineerSlot::class);
    }

    /**
     * @param  Builder<Lead>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', LeadStatus::openValues());
    }

    /**
     * @param  Builder<Lead>  $query
     */
    public function scopeAssignedTo(Builder $query, int $userId): void
    {
        $query->where('assigned_to', $userId);
    }

    /**
     * Whether the visitor agreed to be contacted, which is the only lawful
     * basis this pipeline has for calling them.
     */
    public function hasConsent(): bool
    {
        return $this->consented_at !== null;
    }

    /**
     * The number to reach them on: the WhatsApp number when they gave a
     * separate one, otherwise the phone they entered.
     */
    public function whatsappNumber(): string
    {
        $separate = trim((string) $this->whatsapp);

        return $separate !== '' ? $separate : $this->phone;
    }
}

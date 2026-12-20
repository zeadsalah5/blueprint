<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\Customer;
use Finishing\Portfolio\Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * What a client said, with their permission.
 *
 * One table, not `testimonials` and `reviews` side by side (ADR 13): two
 * tables with no described difference is an invitation to fill one of them
 * with praise nobody said.
 *
 * Three things have to be true before a word of it reaches a page, and the
 * model is the only place that decides: a real project behind it, an editor's
 * approval, and the client's recorded consent. CLAUDE.md's "never output fake
 * reviews" is enforced here rather than remembered in each template.
 *
 * @property int $id
 * @property string $ulid
 * @property int|null $projects_showcase_id
 * @property int|null $customer_id
 * @property string $display_name
 * @property int|null $rating
 * @property bool $is_approved
 * @property bool $has_consent
 * @property Carbon|null $consent_recorded_at
 * @property int $sort
 * @property-read string $body
 * @property-write array<string, string>|string $body
 */
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'projects_showcase_id', 'customer_id', 'display_name', 'body',
        'rating', 'is_approved', 'has_consent', 'consent_recorded_at', 'sort',
    ];

    /** @var array<int, string> */
    public array $translatable = ['body'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'body' => 'array',
            'rating' => 'integer',
            'is_approved' => 'boolean',
            'has_consent' => 'boolean',
            'consent_recorded_at' => 'datetime',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // The date is evidence, so it is stamped when consent is recorded and
        // cleared when it is withdrawn — never typed by hand.
        static::saving(static function (self $testimonial): void {
            if ($testimonial->has_consent && $testimonial->consent_recorded_at === null) {
                $testimonial->consent_recorded_at = now();
            }

            if (! $testimonial->has_consent) {
                $testimonial->consent_recorded_at = null;
            }
        });
    }

    protected static function newFactory(): TestimonialFactory
    {
        return TestimonialFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Consent is the field an audit would ask about, so every change to
        // it is logged with who made it.
        return LogOptions::defaults()
            ->logOnly(['display_name', 'rating', 'is_approved', 'has_consent', 'consent_recorded_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<ShowcaseProject, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(ShowcaseProject::class, 'projects_showcase_id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The one gate. Both flags and a real project: a quote with no work
     * behind it is not proof of anything.
     */
    public function isPublishable(): bool
    {
        return $this->is_approved
            && $this->has_consent
            && $this->projects_showcase_id !== null;
    }

    /**
     * @param  Builder<Testimonial>  $query
     */
    public function scopePublishable(Builder $query): void
    {
        $query->where('is_approved', true)
            ->where('has_consent', true)
            ->whereNotNull('projects_showcase_id');
    }
}

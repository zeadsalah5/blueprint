<?php

declare(strict_types=1);

namespace Finishing\Portfolio\Models;

use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Core\Contracts\SearchableRecord;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Search\SearchType;
use Finishing\Portfolio\Database\Factories\ShowcaseProjectFactory;
use Finishing\Portfolio\Enums\ProjectStage;
use Finishing\Portfolio\Enums\PropertyType;
use Finishing\Seo\Concerns\InteractsWithSeo;
use Finishing\Seo\Contracts\HasSeoMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A finished job, written up as a case study at `/projects/{slug}`.
 *
 * This is the proof the whole SEO strategy rests on: it is what makes a
 * service x area landing page publishable (blueprint section 5), what fills
 * the homepage band phase 03 had to leave out, and the only thing on the
 * site that can honestly say the company has worked in a given area.
 *
 * Named `projects_showcase` because the `projects` module owns execution —
 * phases, payments, change orders — from phase 10. The two never merge: one
 * is public and permanent, the other is operational and private.
 *
 * @property int $id
 * @property string $ulid
 * @property int $area_id
 * @property int $service_id
 * @property int|null $finishing_level_id
 * @property string $slug
 * @property PropertyType $property_type
 * @property int|null $area_sqm
 * @property int|null $duration_weeks
 * @property int|null $completed_year
 * @property PublishStatus $status
 * @property Carbon|null $published_at
 * @property bool $is_featured
 * @property array<int, array<string, mixed>>|null $body
 * @property Carbon|null $updated_at
 * @property-read string $title
 * @property-write array<string, string>|string $title
 * @property-read string $summary
 * @property-write array<string, string>|string $summary
 * @property-read EloquentCollection<int, ShowcaseImage> $images
 */
class ShowcaseProject extends Model implements HasPublicImages, HasSeoMeta, SearchableRecord
{
    /** @use HasFactory<ShowcaseProjectFactory> */
    use HasFactory;

    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use InteractsWithSeo;
    use LogsActivity;
    use Searchable;
    use SoftDeletes;

    public const string MEDIA_COVER = 'cover';

    protected $table = 'projects_showcase';

    /** @var list<string> */
    protected $fillable = [
        'area_id', 'service_id', 'finishing_level_id', 'title', 'summary', 'body',
        'challenges', 'solutions', 'slug', 'property_type', 'area_sqm',
        'duration_weeks', 'completed_year', 'status', 'published_at', 'is_featured',
    ];

    /** @var array<int, string> */
    public array $translatable = ['title', 'summary', 'challenges', 'solutions'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'summary' => 'array',
            'body' => 'array',
            'challenges' => 'array',
            'solutions' => 'array',
            'property_type' => PropertyType::class,
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'area_sqm' => 'integer',
            'duration_weeks' => 'integer',
            'completed_year' => 'integer',
        ];
    }

    protected static function newFactory(): ShowcaseProjectFactory
    {
        return ShowcaseProjectFactory::new();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_COVER)->singleFile();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'slug', 'status', 'published_at', 'area_id', 'service_id', 'is_featured'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<FinishingLevel, $this>
     */
    public function finishingLevel(): BelongsTo
    {
        return $this->belongsTo(FinishingLevel::class);
    }

    /**
     * Every service carried out, not only the headline one.
     *
     * @return BelongsToMany<Service, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'showcase_service', 'projects_showcase_id', 'service_id')
            ->withPivot('sort')
            ->withTimestamps()
            ->orderBy('showcase_service.sort');
    }

    /**
     * @return HasMany<ShowcaseImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ShowcaseImage::class, 'projects_showcase_id')->orderBy('sort');
    }

    /**
     * @return HasMany<Testimonial, $this>
     */
    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class, 'projects_showcase_id')->orderBy('sort');
    }

    /**
     * The photos of one stage, in the editor's order.
     *
     * @return EloquentCollection<int, ShowcaseImage>
     */
    public function imagesOfStage(ProjectStage $stage): EloquentCollection
    {
        return $this->images->where('stage', $stage)->values();
    }

    /**
     * @param  Builder<ShowcaseProject>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === PublishStatus::Published
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    // ---- HasSeo -----------------------------------------------------------

    public function seoRouteName(): string
    {
        return 'projects.show';
    }

    /**
     * @return array<string, mixed>
     */
    public function seoRouteParameters(): array
    {
        return ['slug' => $this->slug];
    }

    public function isSeoIndexable(): bool
    {
        return $this->isPublished();
    }

    /**
     * @return array<string, string|null>
     */
    public function seoTranslations(): array
    {
        return [
            'ar' => $this->getTranslation('title', 'ar', false) ?: null,
            'en' => $this->getTranslation('title', 'en', false) ?: null,
        ];
    }

    public function seoFallbackTitle(string $locale): string
    {
        return (string) $this->getTranslation('title', $locale);
    }

    public function seoFallbackDescription(string $locale): ?string
    {
        $value = trim((string) $this->getTranslation('summary', $locale, false));

        return $value === '' ? null : $value;
    }

    public function seoImageCollection(): ?string
    {
        return self::MEDIA_COVER;
    }

    public function seoLastModified(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    // ---- SearchableRecord --------------------------------------------------

    public function searchType(): SearchType
    {
        return SearchType::Project;
    }

    public function searchBody(string $locale): string
    {
        $parts = [
            (string) $this->getTranslation('summary', $locale, false),
            (string) $this->getTranslation('challenges', $locale, false),
            (string) $this->getTranslation('solutions', $locale, false),
            (string) $this->area?->getTranslation('name', $locale, false),
            (string) $this->service?->getTranslation('name', $locale, false),
            $this->property_type->publicLabel($locale),
        ];

        return trim(preg_replace('/\s+/u', ' ', implode(' ', array_filter($parts))) ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [];
    }
}

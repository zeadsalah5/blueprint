<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Catalog\Database\Factories\ServiceFactory;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\ServiceCardVariant;
use Finishing\Core\Casts\MoneyCast;
use Finishing\Core\Concerns\HasFaqs;
use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Core\Contracts\SearchableRecord;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\Search\SearchType;
use Finishing\Core\Support\Locales;
use Finishing\Core\Support\LocalisedList;
use Finishing\Core\ValueObjects\Money;
use Finishing\Seo\Concerns\InteractsWithSeo;
use Finishing\Seo\Contracts\HasSeoMeta;
use Illuminate\Database\Eloquent\Builder;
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
 * One service the company sells, e.g. "تشطيب شقق كامل".
 *
 * `body` holds Filament Builder blocks in the order the template fixes
 * (overview, included checklist, stages, materials, levels, FAQs); an empty
 * optional block is simply absent and is not rendered (CLAUDE.md).
 *
 * `starting_price` is nullable on purpose: the public card shows "من X" only
 * when the company has a real figure. A missing price renders nothing rather
 * than a guess.
 *
 * @property int $id
 * @property string $ulid
 * @property int $service_category_id
 * @property string $slug
 * @property array<int, array<string, mixed>>|null $body
 * @property Money|null $starting_price
 * @property PriceUnit|null $price_unit
 * @property ServiceCardVariant $card_variant
 * @property bool $is_featured
 * @property PublishStatus $status
 * @property int $sort
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $summary
 * @property-write array<string, string>|string $summary
 * @property-read AreaService|null $pivot the area_service row, when this model
 *   was loaded through Area::services(); null on every other query
 */
class Service extends Model implements HasPublicImages, HasSeoMeta, SearchableRecord
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    use HasFaqs;
    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use InteractsWithSeo;
    use LogsActivity;
    use Searchable;
    use SoftDeletes;

    /** Hero image at the top of the service page. */
    public const string MEDIA_HERO = 'hero';

    /** Square-ish image used on listing cards. */
    public const string MEDIA_CARD = 'card';

    /** Small image laid over the corner of the main one on the service page. */
    public const string MEDIA_DETAIL = 'detail';

    /** Image beside the stages of the work; without one the site's shared one stands in. */
    public const string MEDIA_STAGES = 'stages';

    /** @var list<string> */
    protected $fillable = [
        'service_category_id', 'name', 'summary', 'slug', 'body',
        'starting_price', 'price_unit', 'card_variant', 'is_featured',
        'status', 'sort', 'published_at',
    ];

    /** @var array<int, string> */
    public array $translatable = ['name', 'summary'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'summary' => 'array',
            'body' => 'array',
            'starting_price' => MoneyCast::class,
            'price_unit' => PriceUnit::class,
            'card_variant' => ServiceCardVariant::class,
            'is_featured' => 'boolean',
            'status' => PublishStatus::class,
            'sort' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ServiceFactory
    {
        return ServiceFactory::new();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_HERO)->singleFile();
        $this->addMediaCollection(self::MEDIA_CARD)->singleFile();
        $this->addMediaCollection(self::MEDIA_DETAIL)->singleFile();
        $this->addMediaCollection(self::MEDIA_STAGES)->singleFile();
    }

    /**
     * @return BelongsTo<ServiceCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    /**
     * @return HasMany<ServiceFeature, $this>
     */
    public function features(): HasMany
    {
        return $this->hasMany(ServiceFeature::class)->orderBy('sort');
    }

    /**
     * Areas this service is offered in. The pivot carries its own `is_active`,
     * so a service may exist in an area without being advertised there yet.
     *
     * @return BelongsToMany<Area, $this, AreaService>
     */
    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'area_service')
            ->using(AreaService::class)
            ->withPivot(['is_active', 'landing_page_id'])
            ->withTimestamps();
    }

    /**
     * @param  Builder<Service>  $query
     * @return Builder<Service>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published);
    }

    /**
     * @param  Builder<Service>  $query
     * @return Builder<Service>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function isPublished(): bool
    {
        return $this->status->isPublic();
    }

    public function seoRouteName(): string
    {
        return 'services.show';
    }

    public function seoRouteParameters(): string
    {
        return $this->slug;
    }

    public function isSeoIndexable(): bool
    {
        return $this->isPublished();
    }

    /**
     * The name, in each language the whole page is written in. A service with
     * an English name over an Arabic body has no English page to index.
     *
     * @return array<string, string|null>
     */
    public function seoTranslations(): array
    {
        $this->loadMissing('features');

        $texts = [$this->getTranslations('summary'), $this->body ?? []];

        foreach ($this->features as $feature) {
            $texts[] = [$feature->getTranslations('title'), $feature->getTranslations('description')];
        }

        $out = [];

        foreach (Locales::SUPPORTED as $locale) {
            $name = trim((string) $this->getTranslation('name', $locale, false));
            $out[$locale] = $name === '' || ! LocalisedList::speaks($texts, $locale) ? null : $name;
        }

        return $out;
    }

    public function seoFallbackTitle(string $locale): string
    {
        return (string) $this->getTranslation('name', $locale);
    }

    public function seoFallbackDescription(string $locale): ?string
    {
        $summary = trim((string) $this->getTranslation('summary', $locale));

        return $summary === '' ? null : $summary;
    }

    public function seoImageCollection(): ?string
    {
        return self::MEDIA_HERO;
    }

    public function seoLastModified(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name', 'slug', 'service_category_id', 'starting_price',
                'price_unit', 'is_featured', 'status', 'sort', 'published_at',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function searchType(): SearchType
    {
        return SearchType::Service;
    }

    public function searchBody(string $locale): string
    {
        $parts = [
            (string) $this->getTranslation('summary', $locale, false),
            (string) $this->category?->getTranslation('name', $locale, false),
        ];

        foreach ($this->faqList($locale) as $faq) {
            $parts[] = $faq->question;
            $parts[] = $faq->answer;
        }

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

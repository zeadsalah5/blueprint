<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Catalog\Database\Factories\ServiceFactory;
use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Core\Casts\MoneyCast;
use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\ValueObjects\Money;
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
 * @property string $card_variant
 * @property bool $is_featured
 * @property PublishStatus $status
 * @property int $sort
 * @property Carbon|null $published_at
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $summary
 * @property-write array<string, string>|string $summary
 */
class Service extends Model implements HasMedia
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    /** Hero image at the top of the service page. */
    public const string MEDIA_HERO = 'hero';

    /** Square-ish image used on listing cards. */
    public const string MEDIA_CARD = 'card';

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
}

<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Enums\QualityTier;
use Finishing\Core\Casts\MoneyCast;
use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Finishing\Core\Enums\PublishStatus;
use Finishing\Core\ValueObjects\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * One product in the materials catalogue.
 *
 * `price` is nullable integer piasters cast through Money (CLAUDE.md: never a
 * float). A material with no agreed price shows no price at all, because the
 * brand rule forbids inventing one.
 *
 * @property int $id
 * @property string $ulid
 * @property int $material_category_id
 * @property int|null $brand_id
 * @property string $slug
 * @property QualityTier $quality_tier
 * @property PriceUnit $unit
 * @property Money|null $price
 * @property array<string, string>|null $specifications
 * @property PublishStatus $status
 * @property bool $is_featured
 * @property int $sort
 * @property Carbon|null $published_at
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $description
 * @property-write array<string, string>|string $description
 */
class Material extends Model implements HasPublicImages
{
    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    /** Several images per material, unlike the single-file collections. */
    public const string MEDIA_GALLERY = 'gallery';

    /** @var list<string> */
    protected $fillable = [
        'material_category_id', 'brand_id', 'name', 'description', 'slug',
        'quality_tier', 'unit', 'price', 'specifications', 'status',
        'is_featured', 'sort', 'published_at',
    ];

    /** @var array<int, string> */
    public array $translatable = ['name', 'description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'specifications' => 'array',
            'quality_tier' => QualityTier::class,
            'unit' => PriceUnit::class,
            'price' => MoneyCast::class,
            'status' => PublishStatus::class,
            'is_featured' => 'boolean',
            'sort' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_GALLERY);
    }

    /**
     * @return BelongsTo<MaterialCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'material_category_id');
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @param  Builder<Material>  $query
     * @return Builder<Material>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published);
    }

    /**
     * @param  Builder<Material>  $query
     * @return Builder<Material>
     */
    public function scopeOfTier(Builder $query, QualityTier $tier): Builder
    {
        return $query->where('quality_tier', $tier);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name', 'slug', 'material_category_id', 'brand_id',
                'quality_tier', 'unit', 'price', 'status', 'is_featured', 'sort',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}

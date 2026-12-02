<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Catalog\Database\Factories\ServiceCategoryFactory;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A group of services, e.g. "تشطيبات متكاملة".
 *
 * Categories hold no images of their own: the listing renders each category
 * from its services' cards, so a category only needs a Lucide icon name.
 *
 * @property int $id
 * @property string $ulid
 * @property string $slug
 * @property string|null $icon
 * @property PublishStatus $status
 * @property int $sort
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $summary
 * @property-write array<string, string>|string $summary
 */
class ServiceCategory extends Model
{
    /** @use HasFactory<ServiceCategoryFactory> */
    use HasFactory;

    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'summary', 'slug', 'icon', 'status', 'sort'];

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
            'status' => PublishStatus::class,
            'sort' => 'integer',
        ];
    }

    protected static function newFactory(): ServiceCategoryFactory
    {
        return ServiceCategoryFactory::new();
    }

    /**
     * @return HasMany<Service, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('sort');
    }

    /**
     * Only what the public site may ever see.
     *
     * @param  Builder<ServiceCategory>  $query
     * @return Builder<ServiceCategory>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'icon', 'status', 'sort'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}

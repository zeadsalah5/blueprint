<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Core\Concerns\HasImageConversions;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\Contracts\HasPublicImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A manufacturer whose products the company fits, e.g. Jotun or Cleopatra.
 *
 * `website` and `country` are plain nullable strings: they are facts about a
 * third party, so nothing is invented when they are unknown.
 *
 * @property int $id
 * @property string $ulid
 * @property string $slug
 * @property string|null $website
 * @property string|null $country
 * @property bool $is_active
 * @property int $sort
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $description
 * @property-write array<string, string>|string $description
 */
class Brand extends Model implements HasPublicImages
{
    use HasImageConversions;
    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    public const string MEDIA_LOGO = 'logo';

    /** @var list<string> */
    protected $fillable = ['name', 'slug', 'description', 'website', 'country', 'is_active', 'sort'];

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
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::MEDIA_LOGO)->singleFile();
    }

    /**
     * @return HasMany<Material, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    /**
     * @param  Builder<Brand>  $query
     * @return Builder<Brand>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'website', 'country', 'is_active', 'sort'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}

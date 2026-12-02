<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A family of materials: tiles, paint, sanitaryware, aluminium.
 *
 * `default_unit` only pre-fills the unit when an editor adds a material, so it
 * is a convenience rather than a constraint.
 *
 * @property int $id
 * @property string $ulid
 * @property string $slug
 * @property string|null $icon
 * @property PriceUnit|null $default_unit
 * @property bool $is_active
 * @property int $sort
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $summary
 * @property-write array<string, string>|string $summary
 */
class MaterialCategory extends Model
{
    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'summary', 'slug', 'icon', 'default_unit', 'is_active', 'sort'];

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
            'default_unit' => PriceUnit::class,
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * @return HasMany<Material, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class)->orderBy('sort');
    }

    /**
     * @param  Builder<MaterialCategory>  $query
     * @return Builder<MaterialCategory>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'icon', 'default_unit', 'is_active', 'sort'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}

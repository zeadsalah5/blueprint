<?php

declare(strict_types=1);

namespace Finishing\Pricing\Models;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Which work an estimate counts for one kind of unit.
 *
 * @property int $id
 * @property string $ulid
 * @property PropertyType $property_type
 * @property bool $is_active
 */
class EstimateTemplate extends Model
{
    use HasUlid;
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['property_type', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['property_type' => PropertyType::class, 'is_active' => 'boolean'];
    }

    /**
     * @return HasMany<EstimateTemplateItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(EstimateTemplateItem::class)->orderBy('sort')->orderBy('id');
    }

    /**
     * @param  Builder<EstimateTemplate>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}

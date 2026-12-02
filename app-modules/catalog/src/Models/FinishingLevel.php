<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Finishing\Catalog\Enums\QualityTier;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * One of the four finishing levels: اقتصادي, متوسط, مميز, سوبر لوكس.
 *
 * Deliberately has no price column. A level's rate is time-versioned
 * commercial data and belongs to `price_rules` in the pricing module from
 * phase 07 (ADR 11); this table is the content an editor maintains.
 *
 * `included` is a translatable list of checklist lines, so the comparison
 * table on the public site is editable without a deploy.
 *
 * @property int $id
 * @property string $ulid
 * @property QualityTier $key
 * @property string $slug
 * @property bool $is_active
 * @property int $sort
 * @property-read string $name
 * @property-write array<string, string>|string $name
 * @property-read string $summary
 * @property-write array<string, string>|string $summary
 * @property-read array<int, string> $included
 * @property-write array<string, array<int, string>> $included
 */
class FinishingLevel extends Model
{
    use HasTranslations;
    use HasUlid;
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = ['key', 'name', 'summary', 'included', 'slug', 'sort', 'is_active'];

    /** @var array<int, string> */
    public array $translatable = ['name', 'summary', 'included'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'summary' => 'array',
            'included' => 'array',
            'key' => QualityTier::class,
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * @param  Builder<FinishingLevel>  $query
     * @return Builder<FinishingLevel>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['key', 'name', 'slug', 'is_active', 'sort'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}

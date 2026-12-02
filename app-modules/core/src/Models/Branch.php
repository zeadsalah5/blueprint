<?php

declare(strict_types=1);

namespace Finishing\Core\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A physical office. One row today; the model exists so later phases can scope
 * by branch without a migration across populated tables (phase 15).
 *
 * @property int $id
 * @property string $ulid
 * @property string $slug
 * @property bool $is_active
 * @property int $sort
 */
class Branch extends Model
{
    use HasTranslations;
    use HasUlid;
    use LogsActivity;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name', 'slug', 'phone', 'whatsapp', 'email', 'address',
        'latitude', 'longitude', 'is_active', 'sort',
    ];

    /** @var array<int, string> */
    public array $translatable = ['name', 'address'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'address' => 'array',
            'is_active' => 'boolean',
            'sort' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * @param  Builder<Branch>  $query
     * @return Builder<Branch>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'phone', 'whatsapp', 'email', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}

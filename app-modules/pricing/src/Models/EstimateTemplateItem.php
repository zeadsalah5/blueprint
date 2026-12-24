<?php

declare(strict_types=1);

namespace Finishing\Pricing\Models;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * One line of a template, and how its quantity follows from the unit's size.
 *
 * @property int $id
 * @property string $ulid
 * @property int $estimate_template_id
 * @property int $service_id
 * @property PriceUnit $unit
 * @property string $qty_fixed
 * @property string $qty_per_sqm
 * @property string $qty_per_room
 * @property string $qty_per_bathroom
 * @property bool $is_optional
 * @property int $sort
 */
class EstimateTemplateItem extends Model
{
    use HasUlid;
    use LogsActivity;

    /** @var list<string> */
    protected $fillable = [
        'service_id', 'unit', 'qty_fixed', 'qty_per_sqm', 'qty_per_room',
        'qty_per_bathroom', 'is_optional', 'sort',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => PriceUnit::class,
            'qty_fixed' => 'decimal:3',
            'qty_per_sqm' => 'decimal:3',
            'qty_per_room' => 'decimal:3',
            'qty_per_bathroom' => 'decimal:3',
            'is_optional' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * The quantity in thousandths of a unit.
     *
     * An integer, because it is about to multiply money: 0.1 has no exact
     * float, and an estimate that is a piaster out cannot be explained.
     */
    public function quantityMilli(int $sqm, int $rooms, int $bathrooms): int
    {
        $milli = static fn (string $value): int => (int) round(((float) $value) * 1000);

        return $milli($this->qty_fixed)
            + $milli($this->qty_per_sqm) * $sqm
            + $milli($this->qty_per_room) * $rooms
            + $milli($this->qty_per_bathroom) * $bathrooms;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}

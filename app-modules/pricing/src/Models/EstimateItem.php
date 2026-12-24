<?php

declare(strict_types=1);

namespace Finishing\Pricing\Models;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Pricing\Data\EstimateLine;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $estimate_id
 * @property int|null $service_id
 * @property array<string, string> $name
 * @property array<string, string> $section
 * @property PriceUnit $unit
 * @property int $quantity_milli
 * @property int $unit_min
 * @property int $unit_max
 * @property int $total_min
 * @property int $total_max
 * @property bool $is_optional
 * @property int $sort
 */
class EstimateItem extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = [
        'service_id', 'name', 'section', 'unit', 'quantity_milli', 'unit_min',
        'unit_max', 'total_min', 'total_max', 'is_optional', 'sort',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'section' => 'array',
            'unit' => PriceUnit::class,
            'quantity_milli' => 'integer',
            'unit_min' => 'integer',
            'unit_max' => 'integer',
            'total_min' => 'integer',
            'total_max' => 'integer',
            'is_optional' => 'boolean',
        ];
    }

    public function toLine(): EstimateLine
    {
        return new EstimateLine(
            serviceId: $this->service_id ?? 0,
            name: $this->name,
            section: $this->section,
            unit: $this->unit,
            quantityMilli: $this->quantity_milli,
            unitMin: $this->unit_min,
            unitMax: $this->unit_max,
            totalMin: $this->total_min,
            totalMax: $this->total_max,
            isOptional: $this->is_optional,
        );
    }
}

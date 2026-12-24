<?php

declare(strict_types=1);

namespace Finishing\Pricing\Models;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Pricing\Data\EstimateResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One saved estimate. `lead_id` is a plain column on purpose: the lead belongs
 * to another module, which asks for its estimates through a contract.
 *
 * @property int $id
 * @property string $ulid
 * @property int $lead_id
 * @property string $lead_reference
 * @property PropertyType $property_type
 * @property int $size_sqm
 * @property int $rooms
 * @property int $bathrooms
 * @property int|null $finishing_level_id
 * @property array<string, string> $level_name
 * @property int $total_min
 * @property int $total_max
 * @property string $locale
 * @property Carbon $created_at
 */
class Estimate extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'lead_id', 'lead_reference', 'property_type', 'size_sqm', 'rooms', 'bathrooms',
        'finishing_level_id', 'level_name', 'total_min', 'total_max', 'locale',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'property_type' => PropertyType::class,
            'level_name' => 'array',
            'size_sqm' => 'integer',
            'rooms' => 'integer',
            'bathrooms' => 'integer',
            'total_min' => 'integer',
            'total_max' => 'integer',
        ];
    }

    /**
     * @return HasMany<EstimateItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(EstimateItem::class)->orderBy('sort');
    }

    /** The saved figures, in the shape the screen and the PDF both print. */
    public function result(): EstimateResult
    {
        return new EstimateResult(
            lines: $this->items->map(static fn (EstimateItem $item) => $item->toLine())->values()->all(),
            totalMin: $this->total_min,
            totalMax: $this->total_max,
        );
    }
}

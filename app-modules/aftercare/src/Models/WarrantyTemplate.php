<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * What the company covers and for how long, in its own words. None come with the system.
 *
 * @property int $id
 * @property string $name
 * @property PropertyType|null $property_type
 * @property list<array{name: string, months: int}> $items
 * @property string|null $terms
 */
class WarrantyTemplate extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'property_type', 'items', 'terms'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['property_type' => PropertyType::class, 'items' => 'array'];
    }
}

<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Catalog\Enums\PropertyType;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The phases a new project starts with.
 *
 * @property int $id
 * @property string $name
 * @property PropertyType|null $property_type
 * @property list<array{name: string, tasks?: list<string>}> $phases
 */
class PhaseTemplate extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['name', 'property_type', 'phases'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'property_type' => PropertyType::class,
            'phases' => 'array',
        ];
    }
}

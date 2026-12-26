<?php

declare(strict_types=1);

namespace Finishing\Pricing\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One month's average price of a square metre, for one level in one place.
 *
 * @property int $id
 * @property Carbon $month
 * @property int|null $area_id
 * @property int $scope
 * @property int $finishing_level_id
 * @property int|null $per_sqm
 * @property int|null $offers
 */
class PriceIndexSnapshot extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['month', 'area_id', 'scope', 'finishing_level_id', 'per_sqm', 'offers'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['month' => 'date', 'per_sqm' => 'integer', 'offers' => 'integer'];
    }
}

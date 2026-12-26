<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Carbon\CarbonInterface;
use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property string $ulid
 * @property int $warranty_id
 * @property string $name
 * @property int $months
 * @property Carbon|null $ends_on
 * @property Warranty $warranty
 */
class WarrantyItem extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['warranty_id', 'name', 'months', 'ends_on', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['months' => 'integer', 'ends_on' => 'date'];
    }

    protected static function booted(): void
    {
        $guard = static function (self $item): void {
            if ($item->warranty->status !== WarrantyStatus::Draft) {
                throw new LogicException('The items of an issued warranty are never edited.');
            }
        };

        static::updating($guard);
        static::deleting($guard);
    }

    /**
     * @return BelongsTo<Warranty, $this>
     */
    public function warranty(): BelongsTo
    {
        return $this->belongsTo(Warranty::class);
    }

    /** The last day counts, by the calendar in Cairo. */
    public function isCoveredOn(CarbonInterface $day): bool
    {
        return $this->ends_on !== null && $day->toDateString() <= $this->ends_on->toDateString();
    }
}

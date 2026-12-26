<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Kept as columns and not only printed, so an electronic invoice can be made from it later.
 *
 * @property string $description
 * @property int $quantity_milli
 * @property int $unit_price
 * @property int $subtotal
 * @property int $tax
 * @property int $total
 */
class PaymentRequestLine extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['description', 'quantity_milli', 'unit_price', 'subtotal', 'tax', 'total', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['quantity_milli' => 'integer', 'unit_price' => 'integer', 'subtotal' => 'integer', 'tax' => 'integer', 'total' => 'integer'];
    }

    protected static function booted(): void
    {
        $refuse = static fn () => throw new LogicException('An issued payment request is never edited.');

        static::updating($refuse);
        static::deleting($refuse);
    }
}

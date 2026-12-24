<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Sales\Models\Concerns\SealedOnceSent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A material an item can be done in, at its price per unit.
 *
 * @property int $id
 * @property string $ulid
 * @property int|null $material_id
 * @property string $name
 * @property int $unit_price
 * @property int $sort
 * @property-read QuotationItem $item
 */
class QuotationOption extends Model
{
    use HasUlid;
    use SealedOnceSent;

    /** @var list<string> */
    protected $fillable = ['material_id', 'name', 'unit_price', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['unit_price' => 'integer'];
    }

    protected function isSealed(): bool
    {
        return $this->item->section->version->isSent();
    }

    /**
     * @return BelongsTo<QuotationItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(QuotationItem::class, 'quotation_item_id');
    }
}

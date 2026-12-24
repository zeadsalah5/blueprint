<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Sales\Models\Concerns\SealedOnceSent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property int|null $service_id
 * @property int|null $finishing_level_id
 * @property string $name
 * @property string|null $level_name
 * @property PriceUnit $unit
 * @property int $quantity_milli
 * @property int $sort
 * @property-read QuotationSection $section
 */
class QuotationItem extends Model
{
    use HasUlid;
    use SealedOnceSent;

    /** @var list<string> */
    protected $fillable = ['service_id', 'finishing_level_id', 'name', 'level_name', 'unit', 'quantity_milli', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['unit' => PriceUnit::class, 'quantity_milli' => 'integer'];
    }

    protected function isSealed(): bool
    {
        return $this->section->version->isSent();
    }

    /**
     * @return BelongsTo<QuotationSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(QuotationSection::class, 'quotation_section_id');
    }

    /**
     * @return HasMany<QuotationOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(QuotationOption::class)->orderBy('sort');
    }
}

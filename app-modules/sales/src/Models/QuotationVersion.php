<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Sales\Models\Concerns\SealedOnceSent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property int $quotation_id
 * @property int $number
 * @property string|null $note
 * @property int $tax_rate
 * @property int $subtotal
 * @property int $tax
 * @property int $total
 * @property int|null $size_sqm
 * @property int|null $finishing_level_id
 * @property bool $is_whole_unit
 * @property Carbon|null $sent_at
 * @property Carbon|null $expires_at
 * @property-read Quotation $quotation
 */
class QuotationVersion extends Model
{
    use HasUlid;
    use SealedOnceSent;

    /** @var list<string> */
    protected $fillable = ['number', 'note', 'tax_rate', 'subtotal', 'tax', 'total', 'sent_at', 'expires_at', 'size_sqm', 'finishing_level_id', 'is_whole_unit'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'tax_rate' => 'integer',
            'subtotal' => 'integer',
            'tax' => 'integer',
            'total' => 'integer',
            'size_sqm' => 'integer',
            'is_whole_unit' => 'boolean',
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** What the database holds, so the save that sends it is still allowed. */
    protected function isSealed(): bool
    {
        return $this->getOriginal('sent_at') !== null;
    }

    public function isSent(): bool
    {
        return $this->sent_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * @return BelongsTo<Quotation, $this>
     */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class)->withTrashed();
    }

    /**
     * @return HasMany<QuotationSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(QuotationSection::class)->orderBy('sort');
    }

    /**
     * @return HasMany<QuotationView, $this>
     */
    public function views(): HasMany
    {
        return $this->hasMany(QuotationView::class);
    }

    /**
     * @return HasOne<QuotationResponse, $this>
     */
    public function response(): HasOne
    {
        return $this->hasOne(QuotationResponse::class)->latestOfMany();
    }
}

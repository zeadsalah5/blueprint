<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Sales\Models\Concerns\SealedOnceSent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A room, or any other heading the work is grouped under.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property int $sort
 * @property-read QuotationVersion $version
 */
class QuotationSection extends Model
{
    use HasUlid;
    use SealedOnceSent;

    /** @var list<string> */
    protected $fillable = ['name', 'sort'];

    protected function isSealed(): bool
    {
        return $this->version->isSent();
    }

    /**
     * @return BelongsTo<QuotationVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(QuotationVersion::class, 'quotation_version_id');
    }

    /**
     * @return HasMany<QuotationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('sort');
    }
}

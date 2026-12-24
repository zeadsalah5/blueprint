<?php

declare(strict_types=1);

namespace Finishing\Pricing\Models;

use Finishing\Catalog\Enums\PriceUnit;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Core\Casts\MoneyCast;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Core\ValueObjects\Money;
use Finishing\Identity\Models\User;
use Finishing\Pricing\Database\Factories\PriceRuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * What one service costs at one level, from one date.
 *
 * Never changed and never deleted: `SetPrice` adds a row and `PriceBook` reads
 * the latest one in force. That is what keeps the history honest, so it is
 * enforced here and not only left out of the panel.
 *
 * @property int $id
 * @property string $ulid
 * @property int $service_id
 * @property int|null $finishing_level_id
 * @property PriceUnit $unit
 * @property Money|null $min_price
 * @property Money|null $max_price
 * @property Carbon $effective_from
 * @property string|null $note
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class PriceRule extends Model
{
    /** @use HasFactory<PriceRuleFactory> */
    use HasFactory;

    use HasUlid;

    /** @var list<string> */
    protected $fillable = [
        'service_id', 'finishing_level_id', 'unit', 'min_price', 'max_price',
        'effective_from', 'note', 'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => PriceUnit::class,
            'min_price' => MoneyCast::class,
            'max_price' => MoneyCast::class,
            'effective_from' => 'date',
        ];
    }

    protected static function booted(): void
    {
        $refuse = static fn (): never => throw new LogicException('A price rule is history: add a new one instead.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    protected static function newFactory(): PriceRuleFactory
    {
        return PriceRuleFactory::new();
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    /**
     * @return BelongsTo<FinishingLevel, $this>
     */
    public function finishingLevel(): BelongsTo
    {
        return $this->belongsTo(FinishingLevel::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** What this rule prices: rows sharing a key are one price over time. */
    public function key(): string
    {
        return self::keyFor($this->service_id, $this->finishing_level_id, $this->unit);
    }

    public static function keyFor(int $serviceId, ?int $levelId, PriceUnit $unit): string
    {
        return $serviceId.':'.($levelId ?? '*').':'.$unit->value;
    }

    public function isWithdrawn(): bool
    {
        return $this->min_price === null || $this->max_price === null;
    }
}

<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Finishing\Aftercare\Enums\WarrantyStatus;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One project's warranty. A draft is edited freely; once issued it can be
 * cancelled and never edited, because the customer is holding a copy.
 *
 * @property int $id
 * @property string $ulid
 * @property string|null $reference
 * @property int $project_id
 * @property int $customer_id
 * @property int|null $standing_for
 * @property string $project_reference
 * @property WarrantyStatus $status
 * @property Carbon|null $starts_on
 * @property string|null $terms
 * @property array<string, string>|null $company
 * @property array<string, string>|null $holder
 * @property Carbon|null $issued_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancel_reason
 */
class Warranty extends Model
{
    use HasUlid;

    private const array MAY_CHANGE = ['status', 'standing_for', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'updated_at'];

    /** @var list<string> */
    protected $fillable = ['reference', 'project_id', 'customer_id', 'standing_for', 'project_reference', 'status', 'starts_on', 'terms',
        'company', 'holder', 'issued_at', 'issued_by', 'cancelled_at', 'cancelled_by', 'cancel_reason'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WarrantyStatus::class,
            'starts_on' => 'date',
            'company' => 'array',
            'holder' => 'array',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $warranty): void {
            if ($warranty->getOriginal('status') !== WarrantyStatus::Draft && array_diff(array_keys($warranty->getDirty()), self::MAY_CHANGE) !== []) {
                throw new LogicException('An issued warranty is never edited: cancel it and issue another.');
            }
        });

        static::deleting(static fn () => throw new LogicException('A warranty is never deleted.'));
    }

    /**
     * @return HasMany<WarrantyItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(WarrantyItem::class)->orderBy('sort')->orderBy('id');
    }

    public function isStanding(): bool
    {
        return $this->status === WarrantyStatus::Issued;
    }

    public function verificationUrl(): string
    {
        return route('ar.warranty', $this->ulid);
    }
}

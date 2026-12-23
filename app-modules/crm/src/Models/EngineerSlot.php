<?php

declare(strict_types=1);

namespace Finishing\Crm\Models;

use Finishing\Catalog\Models\Area;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Crm\Database\Factories\EngineerSlotFactory;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A window an engineer is free to attend a site visit in, and the lead that
 * took it.
 *
 * The slot row *is* the booking. A separate bookings table would repeat the
 * engineer, the time and the area, and the two could then disagree about
 * whether a slot is free — which is the one thing a booking system must never
 * be unsure about.
 *
 * Times are stored UTC and shown in Africa/Cairo (CLAUDE.md).
 *
 * @property int $id
 * @property string $ulid
 * @property int $user_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property int|null $area_id
 * @property int|null $lead_id
 * @property Carbon|null $booked_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $reminded_at
 */
class EngineerSlot extends Model
{
    /** @use HasFactory<EngineerSlotFactory> */
    use HasFactory;

    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'user_id', 'starts_at', 'ends_at', 'area_id', 'lead_id',
        'booked_at', 'confirmed_at', 'reminded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'booked_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    protected static function newFactory(): EngineerSlotFactory
    {
        return EngineerSlotFactory::new();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function engineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function isBooked(): bool
    {
        return $this->lead_id !== null;
    }

    /**
     * Slots a visitor could still take: free, and not in the past.
     *
     * @param  Builder<EngineerSlot>  $query
     */
    public function scopeBookable(Builder $query): void
    {
        $query->whereNull('lead_id')->where('starts_at', '>', now());
    }

    /**
     * Slots offered for one area, including the ones offered everywhere.
     *
     * @param  Builder<EngineerSlot>  $query
     */
    public function scopeForArea(Builder $query, int $areaId): void
    {
        $query->where(static function (Builder $inner) use ($areaId): void {
            $inner->whereNull('area_id')->orWhere('area_id', $areaId);
        });
    }
}

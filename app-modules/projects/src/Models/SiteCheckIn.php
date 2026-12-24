<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A supervisor was on site that day. The time, never the place.
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $day
 * @property Carbon $checked_in_at
 */
class SiteCheckIn extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['project_id', 'user_id', 'day', 'checked_in_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day' => 'date:Y-m-d',
            'checked_in_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

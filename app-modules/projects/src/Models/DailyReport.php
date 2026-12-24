<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What a supervisor wrote about one day.
 *
 * @property int $id
 * @property string $ulid
 * @property string $client_id
 * @property int $project_id
 * @property int $user_id
 * @property Carbon $day
 * @property string|null $note
 * @property Carbon $reported_at
 */
class DailyReport extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['client_id', 'project_id', 'user_id', 'day', 'note', 'reported_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day' => 'date:Y-m-d',
            'reported_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ReportPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class)->orderBy('position');
    }
}

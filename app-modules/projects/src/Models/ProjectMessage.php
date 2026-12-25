<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One message between a customer and their project manager.
 *
 * @property int $id
 * @property string $ulid
 * @property int $project_id
 * @property int|null $customer_id
 * @property int|null $user_id
 * @property string $body
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 * @property User|null $user
 * @property Project $project
 */
class ProjectMessage extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['project_id', 'customer_id', 'user_id', 'body', 'read_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function isFromCustomer(): bool
    {
        return $this->customer_id !== null;
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

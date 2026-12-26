<?php

declare(strict_types=1);

namespace Finishing\Notifications\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Notifications\Enums\MessageKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A line in the customer's own list, in the portal.
 *
 * @property int $id
 * @property string $ulid
 * @property int $customer_id
 * @property MessageKind $kind
 * @property string $title
 * @property string|null $url
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 */
class CustomerNotification extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['customer_id', 'kind', 'title', 'url', 'read_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['kind' => MessageKind::class, 'read_at' => 'datetime'];
    }
}

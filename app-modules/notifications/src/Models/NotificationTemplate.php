<?php

declare(strict_types=1);

namespace Finishing\Notifications\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Notifications\Enums\MessageKind;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $ulid
 * @property MessageKind $kind
 * @property string $locale
 * @property string $subject
 * @property string $body
 * @property string|null $note
 */
class NotificationTemplate extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['kind', 'locale', 'subject', 'body', 'note', 'updated_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['kind' => MessageKind::class];
    }
}

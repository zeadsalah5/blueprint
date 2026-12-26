<?php

declare(strict_types=1);

namespace Finishing\Notifications\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Notifications\Enums\MessageTopic;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $customer_id
 * @property MessageTopic $topic
 * @property bool $by_email
 */
class NotificationPreference extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['customer_id', 'topic', 'by_email'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['topic' => MessageTopic::class, 'by_email' => 'boolean'];
    }

    public static function allowsEmail(int $customerId, MessageTopic $topic): bool
    {
        return self::query()->where('customer_id', $customerId)->where('topic', $topic)->value('by_email') ?? true;
    }
}

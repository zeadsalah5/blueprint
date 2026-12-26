<?php

declare(strict_types=1);

namespace Finishing\Notifications\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\Customer;
use Finishing\Notifications\Contracts\MessagePaper;
use Finishing\Notifications\Enums\MessageKind;
use Finishing\Notifications\Enums\MessageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One email to a customer, exactly as it was written, and what became of it.
 *
 * @property int $id
 * @property string $ulid
 * @property MessageKind $kind
 * @property int|null $customer_id
 * @property string $email
 * @property string $locale
 * @property string $subject
 * @property array{body: string, note: string|null, url: string|null, button: string|null, stop: string|null, paper: class-string<MessagePaper>|null, paper_id: int|null} $payload
 * @property MessageStatus $status
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property-read Customer|null $customer
 */
class MessageLog extends Model
{
    use HasUlid;

    protected $table = 'notification_logs';

    /** @var list<string> */
    protected $fillable = ['kind', 'customer_id', 'email', 'locale', 'subject', 'payload', 'status', 'error', 'sent_at'];

    /** @var list<string> */
    protected $hidden = ['payload'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => MessageKind::class,
            'payload' => 'encrypted:array',
            'status' => MessageStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }
}

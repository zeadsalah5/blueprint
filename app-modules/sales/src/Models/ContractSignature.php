<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * The evidence: who signed, what exactly, when, from where, and which mailbox
 * the code went to.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $image_path
 * @property string $fingerprint
 * @property string $email
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon $created_at
 */
class ContractSignature extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['name', 'image_path', 'fingerprint', 'email', 'ip', 'user_agent'];

    protected static function booted(): void
    {
        $refuse = static fn () => throw new LogicException('A signature is never changed.');

        static::updating($refuse);
        static::deleting($refuse);
    }
}

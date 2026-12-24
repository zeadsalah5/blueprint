<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property string $code_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property Carbon $created_at
 */
class SignatureCode extends Model
{
    use HasUlid;

    public const int DIGITS = 6;

    public const int MINUTES = 10;

    public const int MAX_ATTEMPTS = 5;

    public const int MAX_PER_HOUR = 5;

    /** @var list<string> */
    protected $fillable = ['code_hash', 'attempts', 'expires_at', 'used_at'];

    /** @var list<string> */
    protected $hidden = ['code_hash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['attempts' => 'integer', 'expires_at' => 'datetime', 'used_at' => 'datetime'];
    }
}

<?php

declare(strict_types=1);

namespace Finishing\Identity\Models;

use Carbon\CarbonInterface;
use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * One sign-in code. Only its hash is kept.
 *
 * @property int $id
 * @property int $customer_id
 * @property string $code_hash
 * @property int $attempts
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $used_at
 */
class CustomerLoginCode extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['customer_id', 'code_hash', 'expires_at'];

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

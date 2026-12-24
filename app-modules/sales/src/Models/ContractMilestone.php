<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One payment and when it falls due. Collecting it is phase 11.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property int $percent
 * @property int $amount
 * @property int $sort
 * @property int|null $addendum_id
 */
class ContractMilestone extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['addendum_id', 'name', 'percent', 'amount', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['percent' => 'integer', 'amount' => 'integer'];
    }

    protected static function booted(): void
    {
        $refuse = static fn () => throw new LogicException('The terms of a contract are never edited.');

        static::updating($refuse);
        static::deleting($refuse);
    }
}

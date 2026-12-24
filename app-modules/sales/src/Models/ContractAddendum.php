<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Extra work the customer approved after signing.
 *
 * @property int $id
 * @property string $reference
 * @property string $title
 * @property string $description
 * @property int $amount
 * @property Carbon $approved_at
 */
class ContractAddendum extends Model
{
    use HasUlid;

    protected $table = 'contract_addenda';

    /** @var list<string> */
    protected $fillable = ['contract_id', 'reference', 'title', 'description', 'amount', 'approved_at', 'approved_by', 'ip'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'approved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        $refuse = static fn () => throw new LogicException('What the customer approved is never edited.');

        static::updating($refuse);
        static::deleting($refuse);
    }
}

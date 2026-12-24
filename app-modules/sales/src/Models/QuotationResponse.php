<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Sales\Enums\ResponseKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What the customer answered, with the materials and the total they answered on.
 *
 * @property int $id
 * @property string $ulid
 * @property ResponseKind $kind
 * @property string|null $message
 * @property array<int, array{item: string, option: string}> $choices
 * @property int $subtotal
 * @property int $tax
 * @property int $total
 * @property Carbon|null $created_at
 */
class QuotationResponse extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['kind', 'message', 'choices', 'subtotal', 'tax', 'total', 'ip'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ResponseKind::class,
            'choices' => 'array',
            'subtotal' => 'integer',
            'tax' => 'integer',
            'total' => 'integer',
        ];
    }

    /**
     * @return array<string, string> option ULID by item ULID
     */
    public function choiceMap(): array
    {
        return array_column($this->choices, 'option', 'item');
    }
}

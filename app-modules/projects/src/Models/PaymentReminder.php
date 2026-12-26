<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * A reminder that went out, so it goes out once.
 *
 * @property int $step
 */
class PaymentReminder extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['step'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['step' => 'integer'];
    }
}

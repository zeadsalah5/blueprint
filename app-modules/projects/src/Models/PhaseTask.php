<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * One thing to finish inside a phase. For the company, not the customer.
 *
 * @property int $id
 * @property string $title
 * @property bool $is_done
 * @property int $sort
 */
class PhaseTask extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['title', 'is_done', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
        ];
    }
}

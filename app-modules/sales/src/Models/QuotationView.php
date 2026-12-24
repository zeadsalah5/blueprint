<?php

declare(strict_types=1);

namespace Finishing\Sales\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * One time the customer opened the page, and how long it was on screen.
 *
 * @property int $id
 * @property string $ulid
 * @property int $seconds
 */
class QuotationView extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['seconds'];
}

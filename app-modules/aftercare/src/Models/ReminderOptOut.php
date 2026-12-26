<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;

/** A customer who asked for no more periodic reminders. */
class ReminderOptOut extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['customer_id'];
}

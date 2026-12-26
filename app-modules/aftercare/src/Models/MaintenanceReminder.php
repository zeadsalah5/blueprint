<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $project_id
 * @property string $check_key
 * @property int $cycle
 */
class MaintenanceReminder extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['project_id', 'check_key', 'cycle'];
}

<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $ulid
 * @property int $maintenance_request_id
 * @property int|null $maintenance_visit_id
 * @property MaintenanceRequest $request
 */
class MaintenancePhoto extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['ulid', 'maintenance_request_id', 'maintenance_visit_id', 'client_id', 'position'];

    /**
     * @return BelongsTo<MaintenanceRequest, $this>
     */
    public function request(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRequest::class, 'maintenance_request_id');
    }

    public function url(int $size): string
    {
        return route('maintenance-photo', [$this->ulid, $size]);
    }
}

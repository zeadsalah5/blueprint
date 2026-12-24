<?php

declare(strict_types=1);

namespace Finishing\Projects\Models;

use Finishing\Catalog\Models\Area;
use Finishing\Core\Concerns\HasUlid;
use Finishing\Identity\Models\Customer;
use Finishing\Projects\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A job the company has signed for. Not `portfolio`'s showcase projects,
 * which are finished work on the public site.
 *
 * @property int $id
 * @property string $ulid
 * @property string $reference
 * @property int $contract_id
 * @property string $contract_reference
 * @property int $customer_id
 * @property int|null $area_id
 * @property ProjectStatus $status
 * @property int $value
 */
class Project extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = ['reference', 'contract_id', 'contract_reference', 'customer_id', 'area_id', 'status', 'value'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => ProjectStatus::class, 'value' => 'integer'];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }
}

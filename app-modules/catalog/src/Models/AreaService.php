<?php

declare(strict_types=1);

namespace Finishing\Catalog\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * The service x area pairing.
 *
 * It is a real model rather than a bare pivot table because it carries state
 * the business cares about: whether the service is advertised in that area at
 * all, and which landing page (phase 04) covers the combination.
 *
 * `landing_page_id` has no foreign key: `landing_pages` belongs to the seo
 * module, and a module never reaches into another module's tables (CLAUDE.md).
 * The seo module fills it when a combination passes its uniqueness checks.
 *
 * @property int $id
 * @property int $area_id
 * @property int $service_id
 * @property bool $is_active
 * @property int|null $landing_page_id
 */
class AreaService extends Pivot
{
    protected $table = 'area_service';

    public $incrementing = true;

    /** @var list<string> */
    protected $fillable = ['area_id', 'service_id', 'is_active', 'landing_page_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'landing_page_id' => 'integer',
        ];
    }
}

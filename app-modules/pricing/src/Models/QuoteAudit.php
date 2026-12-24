<?php

declare(strict_types=1);

namespace Finishing\Pricing\Models;

use Finishing\Core\Concerns\HasUlid;
use Finishing\Pricing\Data\QuoteAuditResult;
use Finishing\Pricing\Enums\AuditLocation;
use Finishing\Pricing\Enums\AuditTier;
use Finishing\Pricing\Enums\LeadTier;
use Finishing\Pricing\Enums\QuoteRisk;
use Finishing\Pricing\Enums\UnitState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One run of the cost auditor. Amounts are piasters.
 *
 * @property int $id
 * @property string $ulid
 * @property string $audit_code
 * @property int $area
 * @property UnitState $unit_state
 * @property AuditTier $tier
 * @property int $bathrooms
 * @property int $rooms
 * @property int $ac_units
 * @property bool $has_elevator
 * @property bool $needs_aluminum
 * @property AuditLocation|null $location
 * @property int|null $competitor_quote
 * @property QuoteRisk|null $risk_level
 * @property int $direct_cost
 * @property int $cost_plus_total
 * @property int $package_total
 * @property int $hidden_total
 * @property array<string, mixed> $breakdown_json
 * @property LeadTier $lead_tier
 * @property bool $whatsapp_clicked
 * @property string|null $utm_source
 * @property string|null $utm_medium
 * @property string|null $utm_campaign
 * @property string $locale
 * @property Carbon $created_at
 */
class QuoteAudit extends Model
{
    use HasUlid;
    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'audit_code', 'area', 'unit_state', 'tier', 'bathrooms', 'rooms', 'ac_units', 'has_elevator',
        'needs_aluminum', 'location', 'competitor_quote', 'risk_level', 'direct_cost', 'cost_plus_total',
        'package_total', 'hidden_total', 'breakdown_json', 'lead_tier', 'whatsapp_clicked',
        'utm_source', 'utm_medium', 'utm_campaign', 'locale',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'area' => 'integer',
            'unit_state' => UnitState::class,
            'tier' => AuditTier::class,
            'bathrooms' => 'integer',
            'rooms' => 'integer',
            'ac_units' => 'integer',
            'has_elevator' => 'boolean',
            'needs_aluminum' => 'boolean',
            'location' => AuditLocation::class,
            'competitor_quote' => 'integer',
            'risk_level' => QuoteRisk::class,
            'direct_cost' => 'integer',
            'cost_plus_total' => 'integer',
            'package_total' => 'integer',
            'hidden_total' => 'integer',
            'breakdown_json' => 'array',
            'lead_tier' => LeadTier::class,
            'whatsapp_clicked' => 'boolean',
        ];
    }

    /** The figures as the visitor saw them. */
    public function result(): QuoteAuditResult
    {
        return QuoteAuditResult::from($this->breakdown_json);
    }

    /** How much of one item this flat needs, for the PDF. */
    public function quantity(string $item): string
    {
        $count = match ($item) {
            'bathrooms' => $this->bathrooms,
            'kitchen' => 1,
            'doors' => $this->rooms + $this->bathrooms + 1,
            'ac' => $this->ac_units,
            'waterproofing' => $this->bathrooms + 1,
            default => null,
        };

        return (string) match (true) {
            $count !== null => __('auditor.qty.unit', ['n' => $count]),
            in_array($item, ['design', 'accessories'], true) => __('auditor.qty.lump'),
            default => __('auditor.qty.sqm', ['n' => $this->area]),
        };
    }

    /** The ad platforms' value for this visitor: 1% of the budget, in whole pounds. */
    public function trackingValue(): int
    {
        return (int) round($this->cost_plus_total / 10_000);
    }
}

<?php

declare(strict_types=1);

namespace Finishing\Pricing\Livewire;

use Finishing\Core\ValueObjects\Money;
use Finishing\Crm\Data\LeadAttribution;
use Finishing\Pricing\Actions\SaveQuoteAudit;
use Finishing\Pricing\Data\QuoteAuditInput;
use Finishing\Pricing\Enums\AuditLocation;
use Finishing\Pricing\Enums\AuditTier;
use Finishing\Pricing\Enums\UnitState;
use Finishing\Pricing\Models\QuoteAudit;
use Finishing\Pricing\Support\AuditorVisibility;
use Finishing\Pricing\Support\AuditWhatsappLink;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The cost auditor: one form, and the result at once. It never asks who the
 * visitor is; the way on is WhatsApp, with the audit already written out.
 */
class CostAuditor extends Component
{
    public ?int $area = 150;

    public string $unitState = 'red_brick';

    public string $tier = 'super_lux';

    public ?int $bathrooms = 2;

    public ?int $rooms = 3;

    public ?int $acUnits = 3;

    public bool $hasElevator = true;

    public bool $needsAluminum = true;

    public string $location = '';

    /** Whole pounds, as typed. */
    public ?int $competitorQuote = null;

    #[Locked]
    public ?string $auditCode = null;

    /** On every request: hiding the page must close an open tab too. */
    public function boot(AuditorVisibility $visibility): void
    {
        abort_unless($visibility->isVisible(), 404);
    }

    /** A half-finished flat usually has its windows in. The visitor can still change it. */
    public function updatedUnitState(): void
    {
        $this->needsAluminum = $this->unitState !== UnitState::SemiFinished->value;
    }

    public function calculate(SaveQuoteAudit $save): void
    {
        $this->validate($this->rules(), attributes: $this->attributes());

        $limiter = 'cost-auditor:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiter, 20)) {
            $this->addError('form', (string) __('calc.tooMany'));

            return;
        }

        RateLimiter::hit($limiter);

        $audit = $save->handle(
            input: new QuoteAuditInput(
                area: (int) $this->area,
                unitState: UnitState::from($this->unitState),
                tier: AuditTier::from($this->tier),
                bathrooms: (int) $this->bathrooms,
                rooms: (int) $this->rooms,
                acUnits: (int) $this->acUnits,
                hasElevator: $this->hasElevator,
                needsAluminum: $this->needsAluminum,
                location: AuditLocation::tryFrom($this->location),
                competitorQuote: ($this->competitorQuote ?? 0) > 0 ? Money::fromPounds((int) $this->competitorQuote)->piasters : null,
            ),
            locale: app()->getLocale(),
            attribution: LeadAttribution::fromRequest(request()),
        );

        $this->auditCode = $audit->audit_code;

        $this->dispatch('boq-calculated', payload: [
            'event' => 'boq_calculated',
            'area' => $audit->area,
            'tier' => $audit->tier->value,
            'unit_state' => $audit->unit_state->value,
            'lead_tier' => $audit->lead_tier->value,
            'audit_code' => $audit->audit_code,
        ]);
    }

    public function render(AuditWhatsappLink $whatsapp): View
    {
        $audit = $this->auditCode === null
            ? null
            : QuoteAudit::query()->where('audit_code', $this->auditCode)->first();

        return view('livewire.cost-auditor', [
            'audit' => $audit,
            'result' => $audit?->result(),
            'whatsapp' => $audit === null ? null : $whatsapp->for($audit),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'area' => ['required', 'integer', 'min:50', 'max:500'],
            'unitState' => ['required', Rule::enum(UnitState::class)],
            'tier' => ['required', Rule::enum(AuditTier::class)],
            'bathrooms' => ['required', 'integer', 'min:1', 'max:5'],
            'rooms' => ['required', 'integer', 'min:1', 'max:6'],
            'acUnits' => ['required', 'integer', 'min:0', 'max:8'],
            'hasElevator' => ['boolean'],
            'needsAluminum' => ['boolean'],
            'location' => ['nullable', Rule::enum(AuditLocation::class)],
            'competitorQuote' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'area' => (string) __('auditor.area'),
            'unitState' => (string) __('auditor.unitState'),
            'tier' => (string) __('auditor.tierQ'),
            'bathrooms' => (string) __('calc.bathrooms'),
            'rooms' => (string) __('calc.rooms'),
            'acUnits' => (string) __('auditor.ac'),
            'location' => (string) __('auditor.location'),
            'competitorQuote' => (string) __('auditor.quote'),
        ];
    }
}

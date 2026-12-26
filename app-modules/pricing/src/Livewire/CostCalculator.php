<?php

declare(strict_types=1);

namespace Finishing\Pricing\Livewire;

use App\Support\SiteChrome;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Crm\Data\LeadAttribution;
use Finishing\Crm\Rules\EgyptianMobile;
use Finishing\Pricing\Actions\CalculateEstimate;
use Finishing\Pricing\Actions\RenderEstimatePdf;
use Finishing\Pricing\Actions\RequestEstimate;
use Finishing\Pricing\Data\EstimateContact;
use Finishing\Pricing\Data\EstimateInput;
use Finishing\Pricing\Data\EstimateResult;
use Finishing\Pricing\Models\Estimate;
use Finishing\Pricing\Models\EstimateTemplateItem;
use Finishing\Pricing\Support\CalculatorOptions;
use Finishing\Pricing\Support\PricingVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The cost calculator: four steps, then a range.
 *
 * The range is free. The line-by-line breakdown asks for a name and a phone,
 * which is what makes the lead. After that the page reloads, because the
 * conversion event is announced by the layout of the next full page (ADR 83).
 */
class CostCalculator extends Component
{
    public const string SESSION_KEY = 'pricing.calculator';

    /** The saved estimate this visitor unlocked. Never a public property: it names a record. */
    public const string ESTIMATE_KEY = 'pricing.estimate';

    /** The four questions, then the answer. */
    public const int RESULT = 5;

    public int $step = 1;

    public int $furthest = 1;

    public string $propertyType = '';

    public ?int $sqm = null;

    public ?int $rooms = null;

    public ?int $bathrooms = null;

    public ?int $finishingLevelId = null;

    /** @var array<int, string> */
    public array $extras = [];

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $areaSlug = '';

    public bool $consent = false;

    /** The honeypot. A person never sees it. */
    public string $website = '';

    /** On every request: hiding the page must close an open tab too. */
    public function boot(PricingVisibility $visibility): void
    {
        abort_unless($visibility->isVisible(), 404);
    }

    public function mount(): void
    {
        /** @var array<string, mixed> $saved */
        $saved = (array) session(self::SESSION_KEY, []);

        foreach (array_intersect_key($saved, $this->answers()) as $key => $value) {
            $this->{$key} = $value;
        }
    }

    public function updated(): void
    {
        $this->remember();
    }

    /** Levels and extras belong to a type, so a new type starts them again. */
    public function updatedPropertyType(): void
    {
        $this->finishingLevelId = null;
        $this->extras = [];
        $this->furthest = min($this->furthest, 2);
    }

    public function updatedFinishingLevelId(): void
    {
        $this->extras = [];
    }

    public function next(): void
    {
        $this->validate($this->rulesFor($this->step), attributes: $this->attributes());
        $this->goTo($this->step + 1);
    }

    public function back(): void
    {
        $this->goTo(max(1, $this->step - 1));
    }

    public function jumpTo(int $step): void
    {
        if ($step >= 1 && $step <= $this->furthest) {
            $this->goTo($step);
        }
    }

    /** Clears the answers, and the unlocked estimate with them. */
    public function restart(): void
    {
        session()->forget([self::SESSION_KEY, self::ESTIMATE_KEY]);
        $this->reset();
        $this->resetErrorBag();
    }

    public function unlock(RequestEstimate $request): mixed
    {
        if ($this->website !== '') {
            return null;
        }

        $limiter = 'calculator:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiter, 6)) {
            $this->addError('form', (string) __('calc.tooMany'));

            return null;
        }

        $this->validate(
            array_merge(...array_map($this->rulesFor(...), [1, 2, 3, 4, self::RESULT])),
            attributes: $this->attributes(),
        );

        $input = $this->input();

        if ($input === null || app(CalculateEstimate::class)->handle($input) === null) {
            $this->addError('form', (string) __('calc.gone'));

            return null;
        }

        RateLimiter::hit($limiter);

        $estimate = $request->handle(
            input: $input,
            contact: new EstimateContact(
                name: $this->name,
                phone: $this->phone,
                email: trim($this->email) === '' ? null : trim($this->email),
                areaId: $this->areaSlug === '' ? null : Area::query()->where('slug', $this->areaSlug)->value('id'),
            ),
            locale: app()->getLocale(),
            attribution: LeadAttribution::fromRequest(request()),
            consentIp: request()->ip(),
        );

        session()->put(self::ESTIMATE_KEY, $estimate->ulid);

        // No fragment: a URL that differs only by one does not reload the page.
        return $this->redirect(lroute('calculator'));
    }

    public function download(RenderEstimatePdf $pdf): ?StreamedResponse
    {
        $estimate = $this->unlocked();

        if ($estimate === null) {
            return null;
        }

        return response()->streamDownload(
            static function () use ($pdf, $estimate): void {
                echo $pdf->handle($estimate);
            },
            RenderEstimatePdf::fileName($estimate),
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function render(CalculatorOptions $options): View
    {
        $type = PropertyType::tryFrom($this->propertyType);
        $estimate = $this->unlocked();

        return view('livewire.cost-calculator', [
            'types' => $options->propertyTypes(),
            'levels' => $type === null ? [] : $options->levels($type)->all(),
            'extraItems' => $type === null || $this->finishingLevelId === null
                ? []
                : $options->extras($type, $this->finishingLevelId)->all(),
            'estimate' => $estimate,
            'result' => $estimate?->result() ?? ($this->step === self::RESULT ? $this->result() : null),
            'areas' => app(SiteChrome::class)->areaOptions(),
        ]);
    }

    private function result(): ?EstimateResult
    {
        $input = $this->input();

        return $input === null ? null : app(CalculateEstimate::class)->handle($input);
    }

    private function input(): ?EstimateInput
    {
        $type = PropertyType::tryFrom($this->propertyType);

        if ($type === null || $this->sqm === null || $this->finishingLevelId === null) {
            return null;
        }

        return new EstimateInput(
            propertyType: $type,
            sqm: $this->sqm,
            rooms: $this->rooms ?? 0,
            bathrooms: $this->bathrooms ?? 0,
            finishingLevelId: $this->finishingLevelId,
            extras: array_values($this->extras),
        );
    }

    private function unlocked(): ?Estimate
    {
        $ulid = session(self::ESTIMATE_KEY);

        return is_string($ulid) ? Estimate::query()->with('items')->where('ulid', $ulid)->first() : null;
    }

    private function goTo(int $step): void
    {
        $this->step = $step;
        $this->furthest = max($this->furthest, $step);
        $this->remember();
    }

    private function remember(): void
    {
        session()->put(self::SESSION_KEY, $this->answers());
    }

    /**
     * The answers only. A name and phone nobody submitted are not kept.
     *
     * @return array<string, mixed>
     */
    private function answers(): array
    {
        return [
            'step' => $this->step,
            'furthest' => $this->furthest,
            'propertyType' => $this->propertyType,
            'sqm' => $this->sqm,
            'rooms' => $this->rooms,
            'bathrooms' => $this->bathrooms,
            'finishingLevelId' => $this->finishingLevelId,
            'extras' => $this->extras,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function rulesFor(int $step): array
    {
        $options = app(CalculatorOptions::class);
        $type = PropertyType::tryFrom($this->propertyType);

        return match ($step) {
            1 => ['propertyType' => ['required', Rule::in(array_map(static fn (PropertyType $t): string => $t->value, $options->propertyTypes()))]],
            2 => [
                'sqm' => ['required', 'integer', 'min:10', 'max:10000'],
                'rooms' => ['required', 'integer', 'min:0', 'max:50'],
                'bathrooms' => ['required', 'integer', 'min:0', 'max:30'],
            ],
            3 => ['finishingLevelId' => ['required', Rule::in($type === null
                ? []
                : $options->levels($type)->map(static fn (FinishingLevel $level): int => $level->id)->all())]],
            4 => [
                'extras' => ['array'],
                'extras.*' => [Rule::in($type === null || $this->finishingLevelId === null
                    ? []
                    : $options->extras($type, $this->finishingLevelId)->map(static fn (EstimateTemplateItem $item): string => $item->ulid)->all())],
            ],
            default => [
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'phone' => ['required', 'string', new EgyptianMobile],
                'email' => ['nullable', 'email:rfc,filter', 'max:190'],
                'areaSlug' => ['nullable', Rule::in(array_keys(app(SiteChrome::class)->areaOptions()))],
                'consent' => ['accepted'],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return [
            'propertyType' => (string) __('calc.step1'),
            'sqm' => (string) __('calc.sqm'),
            'rooms' => (string) __('calc.rooms'),
            'bathrooms' => (string) __('calc.bathrooms'),
            'finishingLevelId' => (string) __('calc.step3'),
            'name' => (string) __('qfName'),
            'phone' => (string) __('qfPhone'),
            'email' => (string) __('qfEmail'),
            'consent' => (string) __('qfConsent'),
        ];
    }
}

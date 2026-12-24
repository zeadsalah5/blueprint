<?php

declare(strict_types=1);

namespace Finishing\Crm\Livewire;

use App\Support\SiteChrome;
use Finishing\Catalog\Enums\PropertyType;
use Finishing\Catalog\Models\Area;
use Finishing\Catalog\Models\FinishingLevel;
use Finishing\Catalog\Models\Service;
use Finishing\Crm\Actions\StoreDraftFile;
use Finishing\Crm\Actions\SubmitLead;
use Finishing\Crm\Data\LeadAttribution;
use Finishing\Crm\Data\LeadFileDraft;
use Finishing\Crm\Data\LeadSubmission;
use Finishing\Crm\Enums\LeadSource;
use Finishing\Crm\Enums\QuoteStep;
use Finishing\Crm\Exceptions\RejectedUpload;
use Finishing\Crm\Rules\EgyptianMobile;
use Finishing\Crm\Settings\QuoteFormSettings;
use Finishing\Crm\Support\DraftFiles;
use Finishing\Crm\Support\ThankYouLink;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The seven-step quote wizard.
 *
 * Three promises shape this class, all from the board:
 *
 *  - **Next validates the current step only.** Each `QuoteStep` owns its
 *    fields, so a visitor on step two is never told about a question on step
 *    six. Validating the whole form on every click is what makes a long form
 *    feel like an interrogation.
 *  - **Nothing is lost.** Every change is written to the session, so a
 *    refresh, a dropped connection or a mistaken back button finds the
 *    answers where they were. Livewire state alone does not survive a reload.
 *  - **Visited steps are clickable.** `furthest` remembers how far they got;
 *    they can go back and change an answer without walking forward again.
 *
 * Submission goes through `SubmitLead` like every other form, so consent,
 * attribution, assignment and the reference are identical whichever way a
 * lead arrives.
 */
class QuoteWizard extends Component
{
    use WithFileUploads {
        _startUpload as private startLivewireUpload;
    }

    /** Where the answers live between requests. */
    public const string SESSION_KEY = 'crm.quote_wizard';

    /**
     * The files sent so far. In the session and never in a public property:
     * the browser can write to those, and this list decides which file on the
     * server is attached or deleted.
     */
    public const string FILES_KEY = 'crm.quote_files';

    public int $step = 1;

    /** The furthest step reached, which is how far back-navigation may jump. */
    public int $furthest = 1;

    // ---- step 1: the unit ------------------------------------------------
    public string $propertyType = '';

    /** Their own words when none of the tiles fit. */
    public string $propertyTypeNote = '';

    // ---- step 2: the work --------------------------------------------------
    /** @var array<int, string> */
    public array $serviceSlugs = [];

    public string $serviceOther = '';

    // ---- step 3: where -----------------------------------------------------
    public string $governorateSlug = '';

    public string $areaSlug = '';

    public bool $areaNotListed = false;

    public string $areaNote = '';

    // ---- step 4: the detail ------------------------------------------------
    public ?int $sizeSqm = null;

    public ?int $finishingLevelId = null;

    public string $budgetBand = '';

    public string $startWindow = '';

    public string $notes = '';

    // ---- step 5: files -----------------------------------------------------
    /** One file in flight. Emptied as soon as it has been checked. */
    public ?TemporaryUploadedFile $upload = null;

    // ---- step 6: who -------------------------------------------------------
    public string $name = '';

    public string $phone = '';

    public bool $whatsappSame = true;

    public string $whatsapp = '';

    public string $email = '';

    public string $preferredContact = '';

    // ---- step 7 -------------------------------------------------------------
    public bool $consent = false;

    public function mount(): void
    {
        /** @var array<string, mixed> $saved */
        $saved = (array) session(self::SESSION_KEY, []);

        foreach ($saved as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
    }

    /**
     * Persist after every change, not only on Next.
     *
     * A visitor who closes the tab mid-answer and comes back should find it
     * there; waiting for a step transition would lose whatever they were
     * typing when the connection dropped.
     */
    public function updated(): void
    {
        $this->remember();
    }

    /**
     * The upload endpoint opens only while uploads are switched on. Without
     * this anyone could keep sending files to a site that shows no upload step.
     *
     * @param  array<int, array<string, mixed>>  $fileInfo
     */
    #[Renderless]
    public function _startUpload(string $name, array $fileInfo, bool $isMultiple): void
    {
        abort_unless($this->uploadsEnabled() && $name === 'upload' && ! $isMultiple, 403);

        $this->startLivewireUpload($name, $fileInfo, $isMultiple);
    }

    /** One file has arrived: check it, park it, or say why not. */
    public function updatedUpload(StoreDraftFile $store): void
    {
        $file = $this->upload;
        $this->upload = null;

        if ($file === null || ! $this->uploadsEnabled()) {
            return;
        }

        $drafts = $this->files();

        try {
            if (count($drafts) >= DraftFiles::MAX_FILES) {
                $this->refuse($file, (string) __('quote.file.tooMany', ['max' => DraftFiles::MAX_FILES]));

                return;
            }

            if ($file->getSize() > $this->settings()->uploadLimitKb() * 1024) {
                $this->refuse($file, (string) __('quote.file.tooBig', ['max' => DraftFiles::megabytes($this->settings()->uploadLimitKb())]));

                return;
            }

            $drafts[] = $store->handle($file->getRealPath(), $file->getClientOriginalName());
            $this->rememberFiles($drafts);
        } catch (RejectedUpload $e) {
            $this->refuse($file, (string) __('quote.file.'.$e->reason));
        } finally {
            $file->delete();
        }
    }

    /**
     * Called once before a batch. Files arrive one request at a time, so
     * clearing on each arrival would let the next good file wipe the message
     * about a refused one.
     */
    public function clearUploadErrors(): void
    {
        $this->resetErrorBag('upload');
    }

    private function refuse(TemporaryUploadedFile $file, string $why): void
    {
        $this->addError('upload', $file->getClientOriginalName().': '.$why);
    }

    public function removeFile(string $id): void
    {
        $keep = [];

        foreach ($this->files() as $draft) {
            $draft->id === $id ? DraftFiles::delete($draft) : $keep[] = $draft;
        }

        $this->rememberFiles($keep);
        $this->resetErrorBag('upload');
    }

    /**
     * @return list<LeadFileDraft>
     */
    public function files(): array
    {
        /** @var array<int, array<string, mixed>> $saved */
        $saved = (array) session(self::FILES_KEY, []);

        return array_values(array_map(LeadFileDraft::from(...), $saved));
    }

    /**
     * @param  list<LeadFileDraft>  $drafts
     */
    private function rememberFiles(array $drafts): void
    {
        session()->put(self::FILES_KEY, array_map(
            static fn (LeadFileDraft $draft): array => $draft->toArray(),
            $drafts,
        ));
    }

    public function next(): void
    {
        $step = $this->currentStep();

        $this->validate($this->rulesFor($step), attributes: $this->validationAttributes());

        $this->goTo($this->after($step)->value);
    }

    public function back(): void
    {
        $this->goTo($this->before($this->currentStep())->value);
    }

    /** The progress bar's steps are buttons, but only as far as they got. */
    public function jumpTo(int $step): void
    {
        if ($step <= $this->furthest) {
            $this->goTo($step);
        }
    }

    public function submit(SubmitLead $submit): mixed
    {
        // Every step at once, not step by step. A loop stops at the first
        // failing step, so somebody whose session was cleared mid-form — or
        // whose step counter was tampered with — would fix one field, submit,
        // and be told about the next. One merged pass names everything that
        // is wrong in a single answer.
        $rules = [];

        foreach (QuoteStep::enabled($this->uploadsEnabled()) as $step) {
            $rules = array_merge($rules, $this->rulesFor($step));
        }

        $this->validate($rules, attributes: $this->validationAttributes());

        // The short forms are throttled by their route. Every Livewire action
        // shares one route, so this one counts for itself.
        $limiter = 'quote-wizard:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiter, 6)) {
            $this->addError('consent', (string) __('calc.tooMany'));

            return null;
        }

        RateLimiter::hit($limiter);

        $lead = $submit->handle(
            submission: $this->toSubmission(),
            attribution: LeadAttribution::fromRequest(request()),
            consentIp: request()->ip(),
        );

        session()->forget([self::SESSION_KEY, self::FILES_KEY]);

        return $this->redirect(ThankYouLink::for($lead), navigate: false);
    }

    public function render(): View
    {
        $chrome = app(SiteChrome::class);

        return view('livewire.quote-wizard', [
            'steps' => QuoteStep::enabled($this->uploadsEnabled()),
            'current' => $this->currentStep(),
            'propertyTypes' => $this->propertyTypeOptions(),
            'services' => $chrome->serviceOptions(),
            'governorates' => $chrome->regions(),
            'cities' => $this->cityOptions(),
            'coverage' => $this->coverageFor($this->areaSlug),
            'levels' => $this->levelOptions(),
            'budgets' => $this->budgetOptions(),
            'startWindows' => $this->settings()->startWindows(app()->getLocale()),
            'files' => $this->uploadsEnabled() ? $this->files() : [],
            'uploadTypes' => DraftFiles::normaliseTypes($this->settings()->upload_extensions),
            'uploadLimitKb' => $this->settings()->uploadLimitKb(),
        ]);
    }

    /**
     * The review step: every answer the visitor gave, under its own question.
     *
     * Built here rather than in the template because it is the one place that
     * has to agree with what `toSubmission()` will actually store — a review
     * screen that shows something the lead will not carry is worse than no
     * review at all. Blank answers are left out rather than shown empty.
     *
     * @return array<string, string>
     */
    public function reviewRows(): array
    {
        $chrome = app(SiteChrome::class);
        $rows = [];

        $types = $this->propertyTypeOptions();
        if ($this->propertyType !== '') {
            $rows[(string) __('quote.step.Property')] = $this->propertyType === 'other'
                ? trim($this->propertyTypeNote)
                : ($types[$this->propertyType] ?? $this->propertyType);
        }

        if ($this->serviceSlugs !== []) {
            $all = $chrome->serviceOptions();
            $named = array_values(array_intersect_key($all, array_flip($this->serviceSlugs)));
            $rows[(string) __('quote.step.Services')] = implode('، ', $named);
        }

        if (trim($this->serviceOther) !== '') {
            $rows[(string) __('quote.otherService')] = trim($this->serviceOther);
        }

        if ($this->areaNotListed) {
            $rows[(string) __('qfArea')] = trim($this->areaNote);
        } elseif ($this->areaSlug !== '') {
            $rows[(string) __('qfArea')] = $chrome->areaOptions()[$this->areaSlug] ?? $this->areaSlug;
        }

        if ($this->sizeSqm !== null) {
            $rows[(string) __('quote.size')] = (string) $this->sizeSqm;
        }

        if ($this->finishingLevelId !== null) {
            $levels = $this->levelOptions();
            $rows[(string) __('quote.level')] = $levels[$this->finishingLevelId] ?? '';
        }

        if ($this->budgetBand !== '') {
            $budgets = $this->budgetOptions();
            $rows[(string) __('quote.budget')] = $budgets[$this->budgetBand] ?? '';
        }

        if ($this->startWindow !== '') {
            $rows[(string) __('quote.start')] = $this->settings()->startWindows(app()->getLocale())[$this->startWindow] ?? '';
        }

        if (trim($this->notes) !== '') {
            $rows[(string) __('quote.notes')] = trim($this->notes);
        }

        if ($this->uploadsEnabled() && $this->files() !== []) {
            $rows[(string) __('quote.step.Files')] = implode('، ', array_map(
                static fn (LeadFileDraft $draft): string => $draft->name,
                $this->files(),
            ));
        }

        if (trim($this->name) !== '') {
            $rows[(string) __('qfName')] = trim($this->name);
        }

        if (trim($this->phone) !== '') {
            $rows[(string) __('qfPhone')] = EgyptianMobile::normalise($this->phone);
        }

        if (! $this->whatsappSame && trim($this->whatsapp) !== '') {
            $rows[(string) __('qfWhats')] = EgyptianMobile::normalise($this->whatsapp);
        }

        if (trim($this->email) !== '') {
            $rows[(string) __('qfEmail')] = trim($this->email);
        }

        if ($this->preferredContact !== '') {
            $rows[(string) __('quote.method')] = (string) __('quote.method'.ucfirst($this->preferredContact === 'call' ? 'Call' : 'Whats'));
        }

        return array_filter($rows, static fn (string $value): bool => trim($value) !== '');
    }

    // ---- the pieces --------------------------------------------------------

    /**
     * The tiles on step one: the catalogue's closed set, plus "other".
     *
     * "Other" is not an enum case and never will be — the public projects
     * filter runs on that enum, and a free-text value would make "رووف" its
     * own filter. It stores null in `property_type` and the visitor's words in
     * `property_type_note`, the same arrangement `area_note` already uses.
     *
     * @return array<string, string>
     */
    public function propertyTypeOptions(): array
    {
        $out = [];

        foreach (PropertyType::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        $out['other'] = (string) __('quote.other');

        return $out;
    }

    /**
     * The cities of the chosen governorate, as `slug => name`.
     *
     * @return array<string, string>
     */
    public function cityOptions(): array
    {
        if ($this->governorateSlug === '') {
            return [];
        }

        foreach (app(SiteChrome::class)->regions() as $region) {
            if ($region->slug !== $this->governorateSlug) {
                continue;
            }

            $out = [];
            foreach ($region->areas as $area) {
                $out[$area->slug] = $area->name;
            }

            return $out;
        }

        return [];
    }

    /**
     * How many services are offered in an area — the board's coverage badge.
     *
     * Zero is shown as "we will confirm" rather than as a refusal: the company
     * may well take the job, and telling a visitor they are out of area before
     * anyone has looked would turn away a real customer.
     */
    public function coverageFor(string $slug): ?int
    {
        if ($slug === '') {
            return null;
        }

        foreach (app(SiteChrome::class)->regions() as $region) {
            foreach ($region->areas as $area) {
                if ($area->slug === $slug) {
                    return $area->servicesCount;
                }
            }
        }

        return null;
    }

    /** Choosing a governorate clears the city under it. */
    public function updatedGovernorateSlug(): void
    {
        $this->areaSlug = '';
        $this->remember();
    }

    /** Saying the area is not listed clears the one that was picked. */
    public function updatedAreaNotListed(): void
    {
        if ($this->areaNotListed) {
            $this->governorateSlug = '';
            $this->areaSlug = '';
        }

        $this->remember();
    }

    /**
     * The finishing levels, keyed by id — which is what the form posts and
     * what `leads.finishing_level_id` stores.
     *
     * @return array<int, string>
     */
    public function levelOptions(): array
    {
        /** @var array<int, string> $out */
        $out = FinishingLevel::query()
            ->orderBy('sort')
            ->pluck('name', 'id')
            ->map(static fn (mixed $name): string => is_array($name)
                ? (string) ($name[app()->getLocale()] ?? reset($name))
                : (string) $name)
            ->all();

        return $out;
    }

    /**
     * The budget bands as `bN => label`, built from the stored lower bounds.
     * The last band has no upper neighbour, which is what "more than" means —
     * see the setting's own comment.
     *
     * Keyed `b0`, `b1`, … as the board keys them, and **not** `0`, `1`, …:
     * an array with sequential keys from zero is a PHP list, so the select
     * component could not tell it from a plain list of labels and posted the
     * label instead of the index. The board's own convention happens to be
     * the thing that makes that impossible.
     *
     * @return array<string, string>
     */
    public function budgetOptions(): array
    {
        $bounds = $this->settings()->budget_bands;
        $out = [];

        foreach ($bounds as $i => $min) {
            $max = $bounds[$i + 1] ?? null;

            $out['b'.$i] = $max === null
                ? (string) __('quote.budgetFrom', ['min' => $this->egp($min)])
                : (string) __('quote.budgetRange', ['min' => $this->egp($min), 'max' => $this->egp($max)]);
        }

        return $out;
    }

    private function egp(int $piasters): string
    {
        return number_format((int) round($piasters / 100));
    }

    private function uploadsEnabled(): bool
    {
        return $this->settings()->uploads_enabled;
    }

    private function settings(): QuoteFormSettings
    {
        return app(QuoteFormSettings::class);
    }

    private function currentStep(): QuoteStep
    {
        return QuoteStep::tryFrom($this->step) ?? QuoteStep::Property;
    }

    /** The next shown step, skipping any the settings have switched off. */
    private function after(QuoteStep $step): QuoteStep
    {
        $shown = QuoteStep::enabled($this->uploadsEnabled());
        $index = array_search($step, $shown, true);

        return $shown[$index + 1] ?? $step;
    }

    private function before(QuoteStep $step): QuoteStep
    {
        $shown = QuoteStep::enabled($this->uploadsEnabled());
        $index = array_search($step, $shown, true);

        return $index > 0 ? $shown[$index - 1] : $step;
    }

    private function goTo(int $step): void
    {
        $this->step = $step;
        $this->furthest = max($this->furthest, $step);
        $this->remember();
    }

    private function remember(): void
    {
        session()->put(self::SESSION_KEY, $this->state());
    }

    /**
     * Everything worth keeping between requests.
     *
     * @return array<string, mixed>
     */
    private function state(): array
    {
        return [
            'step' => $this->step,
            'furthest' => $this->furthest,
            'propertyType' => $this->propertyType,
            'propertyTypeNote' => $this->propertyTypeNote,
            'serviceSlugs' => $this->serviceSlugs,
            'serviceOther' => $this->serviceOther,
            'governorateSlug' => $this->governorateSlug,
            'areaSlug' => $this->areaSlug,
            'areaNotListed' => $this->areaNotListed,
            'areaNote' => $this->areaNote,
            'sizeSqm' => $this->sizeSqm,
            'finishingLevelId' => $this->finishingLevelId,
            'budgetBand' => $this->budgetBand,
            'startWindow' => $this->startWindow,
            'notes' => $this->notes,
            'name' => $this->name,
            'phone' => $this->phone,
            'whatsappSame' => $this->whatsappSame,
            'whatsapp' => $this->whatsapp,
            'email' => $this->email,
            'preferredContact' => $this->preferredContact,
            'consent' => $this->consent,
        ];
    }

    /**
     * The rules for one step, and nothing else.
     *
     * @return array<string, mixed>
     */
    private function rulesFor(QuoteStep $step): array
    {
        $chrome = app(SiteChrome::class);

        return match ($step) {
            QuoteStep::Property => [
                'propertyType' => ['required', Rule::in(array_keys($this->propertyTypeOptions()))],
                // Only asked for when they picked "other", and then required:
                // an "other" with nothing in it tells us nothing at all.
                'propertyTypeNote' => [
                    Rule::requiredIf($this->propertyType === 'other'),
                    'nullable', 'string', 'max:120',
                ],
            ],
            QuoteStep::Services => [
                'serviceSlugs' => ['required', 'array', 'min:1'],
                'serviceSlugs.*' => [Rule::in(array_keys($chrome->serviceOptions()))],
                'serviceOther' => ['nullable', 'string', 'max:180'],
            ],
            QuoteStep::Location => [
                'areaNotListed' => ['boolean'],
                'areaSlug' => [
                    Rule::requiredIf(! $this->areaNotListed),
                    'nullable', Rule::in(array_keys($chrome->areaOptions())),
                ],
                'areaNote' => [
                    Rule::requiredIf($this->areaNotListed),
                    'nullable', 'string', 'max:180',
                ],
            ],
            QuoteStep::Details => [
                'sizeSqm' => [
                    Rule::requiredIf($this->settings()->require_size),
                    'nullable', 'integer', 'min:10', 'max:100000',
                ],
                'finishingLevelId' => ['nullable', 'integer', Rule::in(array_keys($this->levelOptions()))],
                'budgetBand' => ['nullable', Rule::in(array_keys($this->budgetOptions()))],
                'startWindow' => ['nullable', Rule::in(array_keys($this->settings()->start_windows))],
                'notes' => ['nullable', 'string', 'max:2000'],
            ],
            QuoteStep::Files => [],
            QuoteStep::Contact => [
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'phone' => ['required', 'string', new EgyptianMobile],
                'whatsappSame' => ['boolean'],
                'whatsapp' => [
                    Rule::requiredIf(! $this->whatsappSame),
                    'nullable', 'string', new EgyptianMobile,
                ],
                'email' => [
                    Rule::requiredIf($this->settings()->require_email),
                    'nullable', 'email:rfc', 'max:190',
                ],
                'preferredContact' => ['nullable', Rule::in(['call', 'whatsapp'])],
            ],
            QuoteStep::Review => [
                'consent' => ['accepted'],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    private function validationAttributes(): array
    {
        return [
            'propertyType' => (string) __('quote.step.Property'),
            'propertyTypeNote' => (string) __('quote.other'),
            'serviceSlugs' => (string) __('quote.step.Services'),
            'areaSlug' => (string) __('qfArea'),
            'areaNote' => (string) __('quote.areaNote'),
            'sizeSqm' => (string) __('quote.size'),
            'name' => (string) __('qfName'),
            'phone' => (string) __('qfPhone'),
            'whatsapp' => (string) __('qfWhats'),
            'email' => (string) __('qfEmail'),
            'consent' => (string) __('qfConsent'),
        ];
    }

    private function toSubmission(): LeadSubmission
    {
        $bounds = $this->settings()->budget_bands;
        $bandIndex = $this->budgetBand === '' ? null : (int) substr($this->budgetBand, 1);

        // The headline service is the first the visitor chose; the rest go in
        // the notes until phase 09 gives a lead its own service list.
        $headline = $this->serviceSlugs[0] ?? null;

        return new LeadSubmission(
            name: $this->name,
            phone: $this->phone,
            source: LeadSource::Quote,
            whatsapp: $this->whatsappSame ? null : $this->whatsapp,
            email: $this->email === '' ? null : $this->email,
            serviceId: $headline === null ? null : Service::query()->where('slug', $headline)->value('id'),
            areaId: $this->areaSlug === '' ? null : Area::query()->where('slug', $this->areaSlug)->value('id'),
            areaNote: $this->areaNote === '' ? null : $this->areaNote,
            propertyType: PropertyType::tryFrom($this->propertyType),
            propertyTypeNote: $this->propertyType === 'other' ? $this->propertyTypeNote : null,
            preferredContact: $this->preferredContact === '' ? null : $this->preferredContact,
            sizeSqm: $this->sizeSqm,
            finishingLevelId: $this->finishingLevelId,
            budgetMin: $bandIndex === null ? null : ($bounds[$bandIndex] ?? null),
            budgetMax: $bandIndex === null ? null : ($bounds[$bandIndex + 1] ?? null),
            startWindow: $this->startWindow === '' ? null : $this->startWindow,
            details: $this->detailsText(),
            consented: $this->consent,
            files: $this->uploadsEnabled() ? $this->files() : [],
        );
    }

    /**
     * The visitor's notes, with the answers that have no column of their own
     * appended under their question rather than dropped.
     */
    private function detailsText(): ?string
    {
        $parts = [];

        if (trim($this->notes) !== '') {
            $parts[] = trim($this->notes);
        }

        if (count($this->serviceSlugs) > 1) {
            $all = app(SiteChrome::class)->serviceOptions();
            $named = array_values(array_intersect_key($all, array_flip($this->serviceSlugs)));
            $parts[] = __('quote.alsoAsked').': '.implode('، ', $named);
        }

        if (trim($this->serviceOther) !== '') {
            $parts[] = __('quote.otherService').': '.trim($this->serviceOther);
        }

        $text = trim(implode("\n\n", $parts));

        return $text === '' ? null : $text;
    }
}

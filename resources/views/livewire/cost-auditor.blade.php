{{--
    One form, then the result under it. Built from the quote wizard's pieces,
    since the design kit has no board for this page.
--}}
@php
    use Finishing\Core\ValueObjects\Money;
    use Finishing\Pricing\Enums\AuditLocation;
    use Finishing\Pricing\Enums\AuditTier;
    use Finishing\Pricing\Enums\QuoteRisk;
    use Finishing\Pricing\Enums\UnitState;
    use Finishing\Pricing\Support\PriceText;

    $egp = static fn (int $piasters): string => PriceText::range($piasters, $piasters);
    $percent = static fn (int $basisPoints): string => (string) ($basisPoints / 100);
@endphp
<div class="col" style="gap: 32px">
    <form class="wz" wire:submit="calculate" novalidate>
        <div class="wz-b col" style="gap: 32px">
            <div class="col" style="gap: 14px" x-data="{ area: $wire.entangle('area') }">
                <label class="wq aud-q" for="area">{{ __('auditor.area') }}</label>
                <div class="aud-area">
                    <input type="range" min="50" max="500" step="5" x-model.number="area" aria-label="{{ __('auditor.area') }}">
                    <input class="inp" id="area" type="number" inputmode="numeric" min="50" max="500" x-model.number="area">
                </div>
                @error('area') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
            </div>

            <fieldset class="aud-set">
                <legend class="wq aud-q">{{ __('auditor.unitState') }}</legend>
                <div class="g g3" style="gap: 12px">
                    @foreach (UnitState::cases() as $case)
                        <label class="otile">
                            <input type="radio" class="sr" name="unitState" wire:model.live="unitState" value="{{ $case->value }}">
                            <span class="t-h4">{{ $case->label() }}</span>
                            <span class="t-small t-muted">{{ __('auditor.stateD.'.$case->value) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('unitState') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
            </fieldset>

            <fieldset class="aud-set">
                <legend class="wq aud-q">{{ __('auditor.tierQ') }}</legend>
                <div class="g g3" style="gap: 12px">
                    @foreach (AuditTier::cases() as $case)
                        <label class="otile">
                            <input type="radio" class="sr" name="tier" wire:model="tier" value="{{ $case->value }}">
                            <span class="t-h4">{{ $case->label() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('tier') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
            </fieldset>

            <div class="aud-counts">
                @foreach (['rooms' => [__('calc.rooms'), 1, 6], 'bathrooms' => [__('calc.bathrooms'), 1, 5], 'acUnits' => [__('auditor.ac'), 0, 8]] as $field => [$label, $min, $max])
                    <x-form.field :name="$field" :label="$label" :error="$errors->first($field)">
                        <div class="sel-w">
                            <select class="inp" id="{{ $field }}" wire:model="{{ $field }}">
                                @foreach (range($min, $max) as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                            </select>
                            <x-ui.icon name="chevD" size="sm" />
                        </div>
                    </x-form.field>
                @endforeach
            </div>

            <div class="g g2" style="gap: 12px">
                <label class="chk"><input type="checkbox" wire:model="hasElevator"><span>{{ __('auditor.elevator') }}</span></label>
                <label class="chk"><input type="checkbox" wire:model="needsAluminum"><span>{{ __('auditor.aluminum') }}</span></label>
            </div>

            <div class="g g2" style="gap: 20px">
                <x-form.field name="location" :label="__('auditor.location')" :error="$errors->first('location')" optional>
                    <x-form.select name="location" wire:model="location" :options="collect(AuditLocation::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()" />
                </x-form.field>
                <x-form.field name="competitorQuote" :label="__('auditor.quote')" :error="$errors->first('competitorQuote')" :hint="__('auditor.quoteHint')" optional>
                    <input class="inp" id="competitorQuote" type="number" inputmode="numeric" min="0" wire:model="competitorQuote">
                </x-form.field>
            </div>
        </div>
        <div class="wz-f">
            <div>@error('form') <span class="emsg" role="alert"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror</div>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="calculate">
                <span wire:loading.remove wire:target="calculate">{{ __('auditor.submit') }}</span>
                <span wire:loading wire:target="calculate">{{ __('calc.sending') }}</span>
            </button>
        </div>
    </form>

    @if ($audit)
        <div class="col aud-res" style="gap: 28px" wire:key="{{ $audit->audit_code }}" x-data x-init="$el.scrollIntoView()">
            <div class="col" style="gap: 6px" role="status">
                <h2 class="t-h2" style="margin: 0">{{ __('auditor.resultT') }}</h2>
                <p class="t-small t-muted" style="margin: 0">{{ __('auditor.facts', [
                    'area' => $audit->area, 'state' => $audit->unit_state->label(), 'tier' => $audit->tier->label(),
                    'rooms' => $audit->rooms, 'bathrooms' => $audit->bathrooms, 'code' => $audit->audit_code,
                ]) }}</p>
            </div>

            <div class="g g2" style="gap: 16px">
                @foreach ([
                    ['auditor.costPlusT', $result->supervisionRate, $result->costPlusMin, $result->costPlusMax, $result->costPlusPerSqm],
                    ['auditor.packageT', $result->packageRate, $result->packageMin, $result->packageMax, $result->packagePerSqm],
                ] as [$title, $rate, $min, $max, $perSqm])
                    <div class="aud-card">
                        <h3 class="t-h4" style="margin: 0">{{ __($title, ['percent' => $percent($rate)]) }}</h3>
                        <p class="aud-num">{{ PriceText::range($min, $max) }}</p>
                        <p class="t-small t-muted" style="margin: 0">{{ __('auditor.perSqm', ['amount' => Money::fromPiasters($perSqm)->format(withCurrency: false)]) }}</p>
                    </div>
                @endforeach
            </div>
            @if ($result->savings > 0)
                <p class="tag tag-green aud-save">{{ __('auditor.savings', ['amount' => Money::fromPiasters($result->savings)->format(withCurrency: false)]) }}</p>
            @endif

            @if ($result->risk)
                <div @class(['aud-risk', 'is-high' => $result->risk->level === QuoteRisk::HighRisk, 'is-fair' => $result->risk->level === QuoteRisk::FairRange, 'is-over' => $result->risk->level === QuoteRisk::Overpriced])>
                    <x-ui.icon :name="$result->risk->level === QuoteRisk::FairRange ? 'check' : 'alert'" />
                    <div class="col" style="gap: 4px">
                        <h3 class="t-h4" style="margin: 0">{{ $result->risk->level->label() }}</h3>
                        <p class="t-body" style="margin: 0">{{ $result->risk->message() }}</p>
                    </div>
                </div>
            @endif

            <figure class="aud-card aud-chart" style="--share: {{ $result->advertisedShare() }}%">
                <figcaption class="t-h4">{{ __('auditor.chartT') }}</figcaption>
                <div class="aud-row"><span>{{ __('auditor.advertised') }}</span><strong>{{ $egp($result->package) }}</strong></div>
                <div class="aud-bar" aria-hidden="true"><i class="a"></i></div>
                <div class="aud-row"><span>{{ __('auditor.real') }}</span><span class="row" style="gap: 10px">
                    <strong>{{ $egp($result->truePackage) }}</strong>
                    <button type="button" class="lnk" data-copy="{{ intdiv($result->truePackage, 100) }}" data-copied="{{ __('article.copied') }}">{{ __('auditor.copy') }}</button>
                </span></div>
                <div class="aud-bar" aria-hidden="true"><i class="a"></i><i class="b"></i></div>
                <p class="t-small t-muted aud-key" style="margin: 0"><span class="a">{{ __('auditor.keyBase') }}</span><span class="b">{{ __('auditor.keyHidden') }}</span></p>
                <p class="t-small t-muted" style="margin: 0">{{ __('auditor.trueCostPlus', ['amount' => Money::fromPiasters($result->trueCostPlus)->format(withCurrency: false)]) }}</p>
            </figure>

            <div class="col" style="gap: 14px">
                <h3 class="t-h3" style="margin: 0">{{ __('auditor.baseT') }}</h3>
                <dl class="psum aud-list">
                    @foreach ($result->base as $item)
                        <div><dt>{{ __('auditor.item.'.$item['key']) }}</dt><dd>{{ $egp($item['amount']) }}</dd></div>
                    @endforeach
                    <div class="aud-sum"><dt>{{ __('auditor.direct') }}</dt><dd>{{ $egp($result->direct) }}</dd></div>
                </dl>
            </div>

            <div class="aud-hook col" style="gap: 18px">
                <h3 class="t-h3" style="margin: 0">{{ __('auditor.hiddenT', ['amount' => Money::fromPiasters($result->hiddenTotal)->format(withCurrency: false)]) }}</h3>
                <dl class="psum aud-list">
                    @foreach ($result->openItems() as $item)
                        <div><dt>{{ __('auditor.item.'.$item['key']) }}</dt><dd>{{ $egp($item['amount']) }}</dd></div>
                    @endforeach
                    {{-- Dots, not the real figure under a blur: a blurred number is still in the source. --}}
                    @foreach ($result->lockedKeys() as $key)
                        <div><dt>{{ __('auditor.item.'.$key) }}</dt><dd><span class="aud-lock" aria-hidden="true">••,•••</span><span class="sr">{{ __('auditor.locked') }}</span></dd></div>
                    @endforeach
                </dl>
                @if ($whatsapp)
                    <x-pricing.audit-cta :$audit :href="$whatsapp" type="download_pdf" variant="secondary">{{ __('auditor.unlock') }}</x-pricing.audit-cta>
                @endif
            </div>

            @if ($whatsapp)
                <div class="col" style="gap: 12px">
                    <x-pricing.audit-cta :$audit :href="$whatsapp" type="audit_competitor">
                        {{ $audit->competitor_quote === null
                            ? __('auditor.cta')
                            : __('auditor.ctaQuote', ['amount' => Money::fromPiasters($audit->competitor_quote)->format(withCurrency: false)]) }}
                    </x-pricing.audit-cta>
                    <x-pricing.audit-cta :$audit :href="$whatsapp" type="download_pdf" variant="quiet">{{ __('auditor.ctaPdf') }}</x-pricing.audit-cta>
                </div>
            @endif

            <p class="t-small t-muted" style="margin: 0">{{ __('calc.rangeNote') }}</p>
        </div>
    @endif
</div>

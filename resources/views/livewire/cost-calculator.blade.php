{{--
    Four questions, then a range. Built from the quote wizard's own pieces
    (.wz, .otile, .fld), since the design kit has no board for this page.
--}}
@php
    use Finishing\Pricing\Data\EstimateResult;
    use Finishing\Pricing\Support\PriceText;

    $locale = app()->getLocale();
    $isAnswer = $estimate !== null || $step === 5;
@endphp
<div class="wz">
    @unless ($estimate)
        <div class="wz-h col" style="gap: 18px">
            @unless ($isAnswer)
                <p class="t-caption t-muted" style="margin: 0">{{ __('calc.stepOf', ['n' => $step]) }}</p>
            @endunless
            <nav class="wsteps" style="--wz-steps: 4" aria-label="{{ __('calc.progress') }}">
                @foreach ([1, 2, 3, 4] as $n)
                    <button type="button" @class(['ws', 'cur' => $n === $step, 'done' => $n < $step])
                        @disabled($n > $furthest)
                        @if ($n <= $furthest && $n !== $step) wire:click="jumpTo({{ $n }})" @endif
                        @if ($n === $step) aria-current="step" @endif>
                        <span class="bar" aria-hidden="true"></span>
                        <span>{{ __('calc.step'.$n) }}</span>
                    </button>
                @endforeach
            </nav>
        </div>
    @endunless

    <div class="wz-b col" style="gap: 24px">
        @if ($estimate)
            {{-- Unlocked: the saved figures, not a fresh calculation. --}}
            <div class="col" style="gap: 8px" x-data x-init="document.getElementById('estimate')?.scrollIntoView()">
                <h2 class="wq">{{ __('calc.details') }}</h2>
                <p class="t-small t-muted" style="margin: 0">{{ __('calc.facts', [
                    'type' => $estimate->property_type->publicLabel($locale), 'sqm' => number_format($estimate->size_sqm),
                    'rooms' => $estimate->rooms, 'bathrooms' => $estimate->bathrooms,
                    'level' => EstimateResult::text($estimate->level_name, $locale),
                ]) }}</p>
                <p class="cov cov-ok" role="status"><x-ui.icon name="check" size="sm" />{{ __('calc.saved') }}</p>
                <p class="t-small t-muted" style="margin: 0">{{ __('calc.reference', ['reference' => $estimate->lead_reference]) }}</p>
            </div>

            <div class="tblw" tabindex="0" role="region" aria-label="{{ __('calc.details') }}">
                <table class="atbl ptbl">
                    <thead><tr>
                        <th scope="col">{{ __('calc.item') }}</th><th scope="col">{{ __('calc.qty') }}</th>
                        <th scope="col">{{ __('calc.unitPrice') }}</th><th scope="col">{{ __('calc.lineTotal') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($result->lines as $line)
                            <tr>
                                <th scope="row">{{ EstimateResult::text($line->name, $locale) }}@if ($line->isOptional) <span class="t-caption t-muted">({{ __('calc.optional') }})</span>@endif</th>
                                <td>{{ $line->quantity() }} {{ $line->unit->publicAbbreviation($locale) }}</td>
                                <td>{{ PriceText::range($line->unitMin, $line->unitMax) }}</td>
                                <td>{{ PriceText::range($line->totalMin, $line->totalMax) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-pricing.total :result="$result" />
        @elseif ($step === 1)
            <h2 class="wq">{{ __('calc.q1') }}</h2>
            <div class="g g3" style="gap: 14px">
                @foreach ($types as $type)
                    <label @class(['otile', 'is-on' => $propertyType === $type->value])>
                        <input type="radio" class="sr" name="calc-type" wire:model.live="propertyType" value="{{ $type->value }}">
                        <span class="t-h4">{{ $type->publicLabel($locale) }}</span>
                    </label>
                @endforeach
            </div>
            @error('propertyType') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
        @elseif ($step === 2)
            <h2 class="wq">{{ __('calc.q2') }}</h2>
            <div class="g g3" style="gap: 20px">
                @foreach (['sqm' => [10, 10000], 'rooms' => [0, 50], 'bathrooms' => [0, 30]] as $field => [$min, $max])
                    <x-form.field :name="$field" :label="__('calc.'.$field)" :error="$errors->first($field)">
                        <input class="inp" id="{{ $field }}" type="number" inputmode="numeric" min="{{ $min }}" max="{{ $max }}" wire:model="{{ $field }}" wire:keydown.enter="next">
                    </x-form.field>
                @endforeach
            </div>
        @elseif ($step === 3)
            <h2 class="wq">{{ __('calc.q3') }}</h2>
            <div class="g g2" style="gap: 14px">
                @foreach ($levels as $level)
                    <label @class(['otile', 'is-on' => $finishingLevelId === $level->id])>
                        <input type="radio" class="sr" name="calc-level" wire:model.live="finishingLevelId" value="{{ $level->id }}">
                        <span class="t-h4">{{ $level->name }}</span>
                        <span class="t-small t-muted">{{ implode(' · ', (array) $level->included) }}</span>
                    </label>
                @endforeach
            </div>
            @error('finishingLevelId') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
        @elseif ($step === 4)
            <h2 class="wq">{{ __('calc.q4') }}</h2>
            <p class="t-small t-muted" style="margin: 0">{{ $extraItems === [] ? __('calc.noExtras') : __('calc.extrasHint') }}</p>
            <div class="g g2" style="gap: 12px">
                @foreach ($extraItems as $item)
                    <label @class(['otile', 'is-on' => in_array($item->ulid, $extras, true)])>
                        <input type="checkbox" class="sr" wire:model.live="extras" value="{{ $item->ulid }}">
                        <span>{{ $item->service?->name }}</span>
                    </label>
                @endforeach
            </div>
        @elseif ($result === null)
            <x-ui.note>{{ __('calc.gone') }}</x-ui.note>
        @else
            <div class="col" style="gap: 8px" role="status">
                <h2 class="wq">{{ __('calc.result') }}</h2>
                <p class="t-h2" style="margin: 0">{{ PriceText::range($result->totalMin, $result->totalMax) }}</p>
                <p class="t-small t-muted" style="margin: 0">{{ __('calc.rangeNote') }}</p>
            </div>

            <dl class="psum" aria-label="{{ __('calc.sections') }}">
                @foreach ($result->sections($locale) as $section)
                    <div><dt>{{ $section['name'] }}</dt><dd>{{ PriceText::range($section['min'], $section['max']) }}</dd></div>
                @endforeach
            </dl>

            <form class="gate col" style="gap: 20px" wire:submit="unlock" novalidate>
                <div class="col" style="gap: 6px">
                    <h3 class="t-h3">{{ __('calc.gateT') }}</h3>
                    <p class="t-small t-muted" style="margin: 0">{{ __('calc.gateD') }}</p>
                </div>
                <div class="g g2" style="gap: 20px">
                    <x-form.field name="name" :label="__('qfName')" :error="$errors->first('name')">
                        <input class="inp" id="name" wire:model="name" autocomplete="name" maxlength="120">
                    </x-form.field>
                    <x-form.field name="phone" :label="__('qfPhone')" :error="$errors->first('phone')">
                        <x-form.phone-input name="phone" wire:model="phone" />
                    </x-form.field>
                    <x-form.field name="email" :label="__('qfEmail')" :error="$errors->first('email')" :hint="__('calc.emailHint')" optional>
                        <input class="inp" id="email" type="email" dir="ltr" wire:model="email" autocomplete="email" maxlength="190">
                    </x-form.field>
                    <x-form.field name="areaSlug" :label="__('qfArea')" :error="$errors->first('areaSlug')" optional>
                        <x-form.select name="areaSlug" wire:model="areaSlug" :options="$areas" />
                    </x-form.field>
                </div>
                <div class="hp" aria-hidden="true"><input type="text" wire:model="website" tabindex="-1" autocomplete="off"></div>
                <div class="col" style="gap: 6px">
                    <label class="chk"><input type="checkbox" wire:model="consent"><span class="t-caption">{{ __('qfConsent') }}</span></label>
                    <x-lead.privacy-link />
                    @error('consent') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
                    @error('form') <span class="emsg" role="alert"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
                </div>
                <button type="submit" class="btn btn-primary" style="align-self: flex-start" wire:loading.attr="disabled" wire:target="unlock">
                    <span wire:loading.remove wire:target="unlock">{{ __('calc.unlock') }}</span>
                    <span wire:loading wire:target="unlock">{{ __('calc.sending') }}</span>
                </button>
            </form>
        @endif
    </div>

    <div class="wz-f">
        <div>
            @if ($estimate || ($isAnswer && $result === null))
                <button type="button" class="btn btn-quiet" wire:click="restart">{{ __('calc.restart') }}</button>
            @elseif ($step > 1)
                <button type="button" class="btn btn-quiet" wire:click="back"><x-ui.icon name="arrowL" size="sm" />{{ $isAnswer ? __('calc.edit') : __('quote.prev') }}</button>
            @endif
        </div>
        <div>
            @if ($estimate)
                <button type="button" class="btn btn-primary" wire:click="download" wire:loading.attr="disabled" wire:target="download"><x-ui.icon name="download" size="sm" />{{ __('calc.download') }}</button>
            @elseif (! $isAnswer)
                <button type="button" class="btn btn-primary" wire:click="next">{{ $step === 4 ? __('calc.show') : __('quote.next') }} <x-ui.icon name="arrowR" size="sm" /></button>
            @elseif ($result === null)
                <a class="btn btn-primary" href="{{ lroute('quote') }}">{{ __('calc.askQuote') }}</a>
            @endif
        </div>
    </div>
</div>

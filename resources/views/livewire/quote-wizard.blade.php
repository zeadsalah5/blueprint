{{--
    The seven-step wizard, from docs/design/pages-desktop-ar/Quote.html.

    The progress bar's steps are real <button>s, disabled past where the
    visitor has reached: the board makes visited steps clickable so an answer
    can be changed without walking forward again, and a disabled button says
    "not yet" in a way a styled div cannot.

    Every step's panel is server-rendered by Livewire, so the answers live on
    the server and survive a refresh. There is no client state to lose.
--}}
<div class="wz">

    <div class="wz-h col" style="gap: 18px">
        <p class="t-caption t-muted" style="margin: 0">
            {{ __('quote.stepOf', ['n' => array_search($current, $steps, true) + 1, 'total' => count($steps)]) }}<span class="wz-now" aria-hidden="true"> · {{ $current->label() }}</span>
        </p>

        <nav class="wsteps" style="--wz-steps: {{ count($steps) }}" aria-label="{{ __('quote.progress') }}">
            @foreach ($steps as $index => $step)
                @php
                    $isCurrent = $step === $current;
                    $isDone = $step->value < $current->value;
                    $reached = $step->value <= $furthest;
                @endphp
                <button
                    type="button"
                    @class(['ws', 'cur' => $isCurrent, 'done' => $isDone])
                    @disabled(! $reached)
                    @if ($reached && ! $isCurrent) wire:click="jumpTo({{ $step->value }})" @endif
                    @if ($isCurrent) aria-current="step" @endif
                >
                    <span class="bar" aria-hidden="true"></span>
                    <span>{{ $step->label() }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    <div class="wz-b col" style="gap: 24px">
        <h2 class="wq">{{ $current->question() }}</h2>

        @switch ($current)

            {{-- 1. What kind of unit ------------------------------------ --}}
            @case (Finishing\Crm\Enums\QuoteStep::Property)
                <div class="g g3" style="gap: 14px">
                    @foreach ($propertyTypes as $value => $label)
                        <label @class(['otile', 'is-on' => $propertyType === $value])>
                            <input type="radio" class="sr" wire:model.live="propertyType" value="{{ $value }}">
                            <span class="t-h4">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('propertyType') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror

                @if ($propertyType === 'other')
                    <x-form.field name="propertyTypeNote" :label="__('quote.otherWhich')" :error="$errors->first('propertyTypeNote')">
                        <input class="inp" id="propertyTypeNote" wire:model.blur="propertyTypeNote" maxlength="120">
                    </x-form.field>
                @endif
                @break

            {{-- 2. Which services --------------------------------------- --}}
            @case (Finishing\Crm\Enums\QuoteStep::Services)
                <p class="t-small t-muted" style="margin: 0">{{ __('quote.q.ServicesHint') }}</p>

                <div class="g g2" style="gap: 12px">
                    @foreach ($services as $slug => $name)
                        <label @class(['otile', 'is-on' => in_array($slug, $serviceSlugs, true)])>
                            <input type="checkbox" class="sr" wire:model.live="serviceSlugs" value="{{ $slug }}">
                            <span>{{ $name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('serviceSlugs') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror

                <x-form.field name="serviceOther" :label="__('quote.otherService')" :error="$errors->first('serviceOther')" optional>
                    <input class="inp" id="serviceOther" wire:model.blur="serviceOther" maxlength="180">
                </x-form.field>
                @break

            {{-- 3. Where ------------------------------------------------ --}}
            @case (Finishing\Crm\Enums\QuoteStep::Location)
                @unless ($areaNotListed)
                    <x-form.field name="governorateSlug" :label="__('quote.governorate')">
                        <x-form.select
                            name="governorateSlug"
                            wire:model.live="governorateSlug"
                            :options="collect($governorates)->mapWithKeys(fn ($r) => [$r->slug => $r->name])->all()"
                        />
                    </x-form.field>

                    @if ($cities !== [])
                        <x-form.field name="areaSlug" :label="__('quote.city')" :error="$errors->first('areaSlug')">
                            <x-form.select name="areaSlug" wire:model.live="areaSlug" :options="$cities" />
                        </x-form.field>
                    @endif

                    {{-- The coverage badge. Zero services is "we will
                         confirm", never "you are out of area": the company may
                         well take the job, and turning a real customer away
                         before anyone has looked would be inventing a policy. --}}
                    @if ($coverage !== null)
                        <p @class(['cov', 'cov-ok' => $coverage > 0])>
                            <x-ui.icon :name="$coverage > 0 ? 'check' : 'info'" size="sm" />
                            {{ $coverage > 0 ? __('quote.covered', ['n' => $coverage]) : __('quote.coverCheck') }}
                        </p>
                    @endif
                @endunless

                <label class="chk">
                    <input type="checkbox" wire:model.live="areaNotListed">
                    <span class="t-caption">{{ __('quote.notListed') }}</span>
                </label>

                @if ($areaNotListed)
                    <x-form.field name="areaNote" :label="__('quote.areaNote')" :error="$errors->first('areaNote')">
                        <input class="inp" id="areaNote" wire:model.blur="areaNote" maxlength="180">
                    </x-form.field>
                @endif
                @break

            {{-- 4. The detail ------------------------------------------- --}}
            @case (Finishing\Crm\Enums\QuoteStep::Details)
                <div class="g g2" style="gap: 20px">
                    <x-form.field name="sizeSqm" :label="__('quote.size')" :error="$errors->first('sizeSqm')" optional>
                        <input class="inp" id="sizeSqm" type="number" inputmode="numeric" min="10" max="100000" wire:model.blur="sizeSqm">
                    </x-form.field>

                    @if ($levels !== [])
                        <x-form.field name="finishingLevelId" :label="__('quote.level')" :error="$errors->first('finishingLevelId')" optional>
                            <x-form.select name="finishingLevelId" wire:model.blur="finishingLevelId" :options="$levels" />
                        </x-form.field>
                    @endif

                    <x-form.field name="budgetBand" :label="__('quote.budget')" :error="$errors->first('budgetBand')" optional>
                        <x-form.select name="budgetBand" wire:model.blur="budgetBand" :options="$budgets" />
                    </x-form.field>

                    <x-form.field name="startWindow" :label="__('quote.start')" :error="$errors->first('startWindow')" optional>
                        <x-form.select name="startWindow" wire:model.blur="startWindow" :options="$startWindows" />
                    </x-form.field>
                </div>

                <x-form.field name="notes" :label="__('quote.notes')" :error="$errors->first('notes')" optional>
                    <textarea class="inp" id="notes" rows="4" wire:model.blur="notes" maxlength="2000"></textarea>
                </x-form.field>
                @break

            {{-- 5. Attachments ------------------------------------------ --}}
            @case (Finishing\Crm\Enums\QuoteStep::Files)
                <x-lead.file-drop :files="$files" :types="$uploadTypes" :limit-kb="$uploadLimitKb" />
                @break

            {{-- 6. Who -------------------------------------------------- --}}
            @case (Finishing\Crm\Enums\QuoteStep::Contact)
                <div class="g g2" style="gap: 20px">
                    <x-form.field name="name" :label="__('qfName')" :error="$errors->first('name')">
                        <input class="inp" id="name" wire:model.blur="name" autocomplete="name" maxlength="120">
                    </x-form.field>

                    <x-form.field name="phone" :label="__('qfPhone')" :error="$errors->first('phone')">
                        <x-form.phone-input name="phone" wire:model.blur="phone" />
                    </x-form.field>
                </div>

                <label class="chk">
                    <input type="checkbox" wire:model.live="whatsappSame">
                    <span class="t-caption">{{ __('quote.whatsSame') }}</span>
                </label>

                @unless ($whatsappSame)
                    <x-form.field name="whatsapp" :label="__('qfWhats')" :error="$errors->first('whatsapp')">
                        <x-form.phone-input name="whatsapp" wire:model.blur="whatsapp" />
                    </x-form.field>
                @endunless

                <x-form.field name="email" :label="__('qfEmail')" :error="$errors->first('email')" optional>
                    <input class="inp" id="email" type="email" wire:model.blur="email" autocomplete="email" maxlength="190">
                </x-form.field>

                <x-form.field name="preferredContact" :label="__('quote.method')" :error="$errors->first('preferredContact')" optional>
                    <x-form.select name="preferredContact" wire:model.blur="preferredContact" :options="[
                        'call' => __('quote.methodCall'),
                        'whatsapp' => __('quote.methodWhats'),
                    ]" />
                </x-form.field>
                @break

            {{-- 7. Review ----------------------------------------------- --}}
            @case (Finishing\Crm\Enums\QuoteStep::Review)
                <dl class="rev">
                    @foreach ($this->reviewRows() as $label => $value)
                        <div>
                            <dt class="t-caption t-muted">{{ $label }}</dt>
                            <dd class="t-body">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <label class="chk">
                    <input type="checkbox" wire:model.live="consent">
                    <span class="t-caption">{{ __('qfConsent') }}</span>
                </label>
                <x-lead.privacy-link />
                @error('consent') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
                @break

        @endswitch
    </div>

    <div class="wz-f">
        <div>
            @unless ($current->isFirst())
                <button type="button" class="btn btn-quiet" wire:click="back">
                    <x-ui.icon name="arrowL" size="sm" />{{ __('quote.prev') }}
                </button>
            @endunless
        </div>

        <div>
            @if ($current->isLast())
                <button type="button" class="btn btn-primary" wire:click="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="submit">{{ __('quote.send') }}</span>
                    <span wire:loading wire:target="submit">{{ __('quote.sending') }}</span>
                </button>
            @else
                <button type="button" class="btn btn-primary" wire:click="next">
                    {{ __('quote.next') }} <x-ui.icon name="arrowR" size="sm" />
                </button>
            @endif
        </div>
    </div>

</div>

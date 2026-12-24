{{--
    One customer's quotation. Built from the site's own pieces, since the
    design kit has no board for it. On a phone the total stays at the bottom
    of the screen while the materials change above it.
--}}
@php
    use Finishing\Sales\Enums\QuotationStatus;
    use Finishing\Sales\Support\Amount;
    use Finishing\Sales\Support\Quantity;
@endphp
<div @class(['qt', 'is-answerable' => $answerable])>
    <header class="col" style="gap: 12px">
        <span class="eyebrow">{{ __('quotation.title', ['reference' => $quotation->reference]) }}</span>
        <h1 class="t-h2" style="margin: 0">{{ __('quotation.hello', ['name' => $quotation->customer_name]) }}</h1>
        <p class="t-small t-muted" style="margin: 0">
            {{ __('quotation.version', ['number' => $version->number]) }}
            · {{ __('quotation.validUntil', ['date' => $version->expires_at?->timezone('Africa/Cairo')->translatedFormat('j F Y')]) }}
        </p>
    </header>

    @if ($superseded)
        <div class="qt-msg is-warn" role="status"><x-ui.icon name="refresh" /><p>{{ __('quotation.problem.superseded') }}</p></div>
    @elseif ($expired)
        <div class="qt-msg is-warn" role="status"><x-ui.icon name="clock" /><p>{{ __('quotation.problem.expired') }}</p></div>
    @elseif ($status === QuotationStatus::Accepted)
        <div class="qt-msg is-ok" role="status"><x-ui.icon name="check" /><p>{{ __('quotation.accepted') }}</p></div>
    @elseif ($status === QuotationStatus::Rejected)
        <div class="qt-msg" role="status"><x-ui.icon name="info" /><p>{{ __('quotation.rejected') }}</p></div>
    @elseif ($status === QuotationStatus::ChangesRequested)
        <div class="qt-msg is-ok" role="status"><x-ui.icon name="check" /><p>{{ __('quotation.changesSent') }}</p></div>
    @endif

    {{-- An offer that is no longer open is not left on screen to be argued from. --}}
    @unless ($expired || $superseded)
        <div class="qt-grid">
            <div class="col" style="gap: 20px">
                @foreach ($version->sections as $section)
                    <section class="qt-sec" wire:key="{{ $section->ulid }}">
                        <div class="qt-sh">
                            <h2 class="t-h4" style="margin: 0">{{ $section->name }}</h2>
                            <strong>{{ Amount::text($totals->sections[$section->ulid]) }}</strong>
                        </div>
                        @foreach ($section->items as $item)
                            @php $option = $item->options->firstWhere('ulid', $totals->choices[$item->ulid]); @endphp
                            <div class="qt-item" wire:key="{{ $item->ulid }}">
                                <div class="qt-ih">
                                    <div class="col" style="gap: 4px; min-width: 0">
                                        <h3>{{ $item->name }} @if ($item->level_name)<span class="tag tag-xs">{{ $item->level_name }}</span>@endif</h3>
                                        <p class="t-small t-muted" style="margin: 0">
                                            @if ($item->options->count() === 1){{ $option->name }} · @endif
                                            {{ Quantity::text($item->quantity_milli) }} {{ $item->unit->publicAbbreviation() }}
                                            × {{ Amount::text($option->unit_price) }}
                                        </p>
                                    </div>
                                    <strong>{{ Amount::text($totals->lines[$item->ulid]) }}</strong>
                                </div>

                                @if ($item->options->count() > 1)
                                    <fieldset class="qt-opts" @disabled(! $answerable)>
                                        <legend class="t-small">{{ __('quotation.choose') }}</legend>
                                        @foreach ($item->options as $choice)
                                            @php $difference = \Finishing\Sales\Actions\CalculateQuotationTotal::line($choice->unit_price, $item->quantity_milli) - $totals->lines[$item->ulid]; @endphp
                                            <label class="qt-opt" wire:key="{{ $choice->ulid }}">
                                                <input type="radio" name="o-{{ $item->ulid }}" wire:model.live="choices.{{ $item->ulid }}" value="{{ $choice->ulid }}">
                                                <span class="col" style="gap: 2px; min-width: 0">
                                                    <b>{{ $choice->name }}</b>
                                                    <small>{{ __('quotation.perUnit', ['price' => Amount::text($choice->unit_price), 'unit' => $item->unit->publicAbbreviation()]) }}</small>
                                                </span>
                                                <span class="qt-diff">
                                                    @if ($choice->is($option))
                                                        {{ __('quotation.chosen') }}
                                                    @elseif ($difference === 0)
                                                        {{ __('quotation.same') }}
                                                    @else
                                                        {{ __($difference > 0 ? 'quotation.more' : 'quotation.less', ['amount' => Amount::text(abs($difference))]) }}
                                                    @endif
                                                </span>
                                            </label>
                                        @endforeach
                                    </fieldset>
                                @endif
                            </div>
                        @endforeach
                    </section>
                @endforeach

                @if ($version->note)
                    <section class="qt-sec qt-note">
                        <h2 class="t-h4" style="margin: 0">{{ __('quotation.notes') }}</h2>
                        <p class="t-body" style="margin: 0; white-space: pre-line">{{ $version->note }}</p>
                    </section>
                @endif
            </div>

            <aside class="qt-side">
                <div class="qt-sum">
                    <h2 class="t-h4" style="margin: 0">{{ __('quotation.summary') }}</h2>
                    <dl>
                        @foreach ($version->sections as $section)
                            <div><dt>{{ $section->name }}</dt><dd>{{ Amount::text($totals->sections[$section->ulid]) }}</dd></div>
                        @endforeach
                        @if ($version->tax_rate > 0)
                            <div class="qt-line"><dt>{{ __('quotation.subtotal') }}</dt><dd>{{ Amount::text($totals->subtotal) }}</dd></div>
                            <div><dt>{{ __('quotation.tax', ['percent' => $version->tax_rate / 100]) }}</dt><dd>{{ Amount::text($totals->tax) }}</dd></div>
                        @endif
                    </dl>
                    <p class="qt-total" aria-live="polite"><span>{{ __('quotation.total') }}</span><strong>{{ Amount::text($totals->total) }}</strong></p>

                    @error('form') <span class="emsg" role="alert"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror

                    @if ($answerable && $panel === '')
                        <button type="button" class="btn btn-primary qt-d" wire:click="open('accept')">{{ __('quotation.accept') }}</button>
                        <button type="button" class="btn btn-quiet" wire:click="open('changes')">{{ __('quotation.askChange') }}</button>
                    @endif

                    @if ($answerable && $panel === 'accept')
                        <div class="qt-ask" id="answer" x-data x-init="$el.scrollIntoView({ block: 'center' })">
                            <h3 class="t-h4" style="margin: 0">{{ __('quotation.confirmT') }}</h3>
                            <p class="t-small" style="margin: 0">{{ __('quotation.confirmD', ['total' => Amount::text($totals->total)]) }}</p>
                            <button type="button" class="btn btn-primary" wire:click="accept" wire:loading.attr="disabled">{{ __('quotation.confirm') }}</button>
                            <button type="button" class="btn btn-quiet" wire:click="open('')">{{ __('quotation.back') }}</button>
                        </div>
                    @elseif ($answerable && $panel !== '')
                        <form class="qt-ask" wire:submit="send" novalidate x-data x-init="$el.scrollIntoView({ block: 'center' })">
                            <x-form.field name="message" :label="__($panel === 'reject' ? 'quotation.reasonL' : 'quotation.changeL')" :error="$errors->first('message')">
                                <textarea class="inp qtxt" id="message" rows="4" maxlength="2000" wire:model="message"></textarea>
                            </x-form.field>
                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __($panel === 'reject' ? 'quotation.sendReject' : 'quotation.sendChange') }}</button>
                            <button type="button" class="btn btn-quiet" wire:click="open('')">{{ __('quotation.back') }}</button>
                        </form>
                    @endif

                    <button type="button" class="qt-link" wire:click="download" wire:loading.attr="disabled" wire:target="download">
                        <x-ui.icon name="download" size="sm" />{{ __('quotation.pdf') }}
                    </button>
                    @if ($answerable && $panel === '')
                        <button type="button" class="qt-link is-muted" wire:click="open('reject')">{{ __('quotation.reject') }}</button>
                    @endif
                </div>
            </aside>
        </div>

        @if ($answerable && $panel === '')
            <div class="qt-bar">
                <p><span>{{ __('quotation.total') }}</span><strong>{{ Amount::text($totals->total) }}</strong></p>
                <button type="button" class="btn btn-primary" wire:click="open('accept')">{{ __('quotation.accept') }}</button>
            </div>
        @endif
    @endunless
</div>

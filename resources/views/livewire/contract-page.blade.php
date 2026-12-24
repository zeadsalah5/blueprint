{{-- The contract to read, then sign: name, drawing, and a code sent to the email on it. --}}
@php
    use Finishing\Sales\Enums\ContractStatus;
    use Finishing\Sales\Support\Amount;
    use Finishing\Sales\Support\Quantity;

    $signed = $contract->status === ContractStatus::Signed;
@endphp
<div class="qt ct">
    <header class="col" style="gap: 12px">
        <span class="eyebrow">{{ __('contract.title', ['reference' => $contract->reference]) }}</span>
        <h1 class="t-h2" style="margin: 0">{{ $signed ? __('contract.signedT') : __('contract.heading') }}</h1>
        <p class="t-small t-muted" style="margin: 0">
            {{ __('contract.from', ['reference' => $contract->quotation->reference]) }}
            @if ($open) · {{ __('contract.signBy', ['date' => $contract->expires_at->timezone('Africa/Cairo')->translatedFormat('j F Y')]) }}@endif
        </p>
    </header>

    @if ($signed)
        <div class="qt-msg is-ok" role="status" x-data x-init="$el.scrollIntoView({ block: 'center' })"><x-ui.icon name="check" /><p>{{ __('contract.signedD', ['email' => $maskedEmail]) }}</p></div>
    @elseif (! $open)
        <div class="qt-msg is-warn" role="status"><x-ui.icon name="clock" /><p>{{ __($contract->status === ContractStatus::Void ? 'contract.void' : 'contract.problem.expired') }}</p></div>
    @endif

    @if ($open || $signed)
        <article class="qt-sec ct-doc">
            {{-- Written and binding in Arabic, on the English page as well. --}}
            <div class="ct-body" lang="ar" dir="rtl">{{ $contract->body }}</div>
        </article>

        <section class="qt-sec">
            <div class="qt-sh"><h2 class="t-h4" style="margin: 0">{{ __('contract.items') }}</h2><strong>{{ Amount::text($contract->total) }}</strong></div>
            @foreach ($contract->version->sections as $section)
                <details class="ct-items">
                    <summary><span>{{ $section->name }}</span><strong>{{ Amount::text($totals->sections[$section->ulid]) }}</strong></summary>
                    <ul>
                        @foreach ($section->items as $item)
                            <li>
                                <span>{{ $item->name }} — {{ $item->options->firstWhere('ulid', $totals->choices[$item->ulid])->name }}
                                    <small>{{ Quantity::text($item->quantity_milli) }} {{ $item->unit->publicAbbreviation() }}</small></span>
                                <b>{{ Amount::text($totals->lines[$item->ulid]) }}</b>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
            @if ($contract->version->tax_rate > 0)
                <p class="ct-tax"><span>{{ __('quotation.tax', ['percent' => $contract->version->tax_rate / 100]) }}</span><strong>{{ Amount::text($totals->tax) }}</strong></p>
            @endif
        </section>

        <section class="qt-sec">
            <div class="qt-sh"><h2 class="t-h4" style="margin: 0">{{ __('contract.payments') }}</h2></div>
            <ol class="ct-pay">
                @foreach ($contract->milestones as $row)
                    <li><span><bdi>{{ $row->name }}</bdi> <small>{{ $row->percent / 100 }}%</small></span><strong>{{ Amount::text($row->amount) }}</strong></li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($signed)
        <button type="button" class="btn btn-primary ct-dl" wire:click="download" wire:loading.attr="disabled"><x-ui.icon name="download" size="sm" />{{ __('contract.download') }}</button>
    @elseif ($open)
        <section class="qt-sec ct-sign" aria-labelledby="sign-h">
            <h2 class="t-h3" id="sign-h" style="margin: 0">{{ __('contract.signT') }}</h2>

            <x-form.field name="name" :label="__('contract.name')" :error="$errors->first('name')">
                <input class="inp" id="name" type="text" maxlength="120" autocomplete="name" wire:model="name">
            </x-form.field>

            <div class="fld">
                <div class="ct-padh">
                    <span class="lbl" id="pad-l">{{ __('contract.draw') }}</span>
                    <button type="button" class="qt-link" data-sign-clear>{{ __('contract.clear') }}</button>
                </div>
                {{-- Left alone between requests, or a redraw would wipe the signature. --}}
                <div wire:ignore>
                    <canvas class="ct-pad" data-sign-pad aria-labelledby="pad-l" role="img"></canvas>
                </div>
                @error('drawing') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
            </div>

            <div class="fld">
                <label class="chk"><input type="checkbox" wire:model="agreed"><span>{{ __('contract.agree') }}</span></label>
                @error('agreed') <span class="emsg"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
            </div>

            @if ($codeSent)
                <form class="qt-ask" wire:submit="sign" novalidate>
                    <p class="t-small" style="margin: 0" role="status">{{ __('contract.codeSent', ['email' => $maskedEmail]) }}</p>
                    <x-form.field name="code" :label="__('contract.code')" :error="$errors->first('code')">
                        <input class="inp ct-code" id="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" dir="ltr" wire:model="code">
                    </x-form.field>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('contract.sign') }}</button>
                    <button type="button" class="qt-link" wire:click="sendCode" wire:loading.attr="disabled">{{ __('contract.resend') }}</button>
                </form>
            @else
                <button type="button" class="btn btn-primary" wire:click="sendCode" wire:loading.attr="disabled">{{ __('contract.getCode') }}</button>
                <p class="t-small t-muted" style="margin: 0">{{ __('contract.codeWhere', ['email' => $maskedEmail]) }}</p>
                @error('code') <span class="emsg" role="alert"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
            @endif
        </section>
        <button type="button" class="qt-link" wire:click="download" wire:loading.attr="disabled" wire:target="download"><x-ui.icon name="download" size="sm" />{{ __('contract.downloadDraft') }}</button>
    @endif
    @error('form') <span class="emsg" role="alert"><x-ui.icon name="alert" size="sm" />{{ $message }}</span> @enderror
</div>

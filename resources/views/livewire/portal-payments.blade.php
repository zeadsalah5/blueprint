@php
    use Finishing\Core\ValueObjects\Money;
    use Finishing\Projects\Enums\MilestoneState;
    use Finishing\Projects\Support\SpacedNumbers;

    $money = fn (int $piasters): string => __('calc.amount', ['amount' => Money::fromPiasters($piasters)->format(withCurrency: false)]);
    $date = fn ($value): string => $value->locale(app()->getLocale())->isoFormat('D MMMM YYYY');
@endphp
{{-- The page's one listener is the project's own element. Its news reaches here as it bubbles. --}}
<div x-on:live.window.debounce.300ms="$wire.$refresh()">
    @if ($open)
        <section class="fa-stack" id="payments" aria-labelledby="payments-title">
            <h2 class="fa-sub" id="payments-title">{{ __('portal.payments') }}</h2>
            <div class="fa-card">
                <span class="fa-between"><span>{{ __('portal.pay.paid') }}</span><b>{{ $money($balance->paid) }}</b></span>
                @if ($balance->total > 0)
                    <span class="fa-meter"><progress max="{{ $balance->total }}" value="{{ $balance->paid }}" aria-label="{{ __('portal.pay.paid') }}"></progress></span>
                @endif
                <span class="fa-between"><span>{{ __('portal.pay.remaining') }}</span><b>{{ $money($balance->remaining()) }}</b></span>
                <span class="fa-between fa-total"><span>{{ __('portal.total') }}</span><b>{{ $money($balance->total) }}</b></span>
            </div>

            @foreach ($owed as $row)
                @php($request = $row->request)
                <article class="fa-card is-waiting" wire:key="owed-{{ $row->ulid }}">
                    <span class="fa-between"><strong>{{ $row->name }}</strong><b>{{ $money($request->outstanding()) }}</b></span>
                    <span class="fa-muted">{{ $request->isOverdue() ? __('portal.pay.late', ['date' => $date($request->due_on)]) : __('portal.pay.dueOn', ['date' => $date($request->due_on)]) }}</span>
                    @if ($request->paid() > 0)
                        <span class="fa-muted">{{ __('portal.pay.partly', ['paid' => $money($request->paid()), 'total' => $money($request->total)]) }}</span>
                    @endif
                    @if ($request->hasProofWaiting())
                        <p class="fa-text" role="status">{{ __('portal.pay.reviewing') }}</p>
                    @elseif ($refused->has($row->ulid))
                        <p class="emsg">{{ __('portal.pay.refused', ['reason' => $refused[$row->ulid]->rejection_reason]) }}</p>
                    @endif

                    @if ($sending === $request->ulid)
                        <form class="fa-stack" wire:submit="send" x-data="{ busy: false, failed: false }"
                            x-on:livewire-upload-start="busy = true; failed = false" x-on:livewire-upload-finish="busy = false" x-on:livewire-upload-error="busy = false; failed = true">
                            <label class="btn btn-secondary fa-choose">
                                <span x-show="! busy">{{ $picture ? __('portal.pay.pictureChosen') : __('portal.pay.choosePicture') }}</span>
                                <span x-show="busy" x-cloak role="status">{{ __('portal.pay.uploading') }}</span>
                                <input class="fa-file" type="file" accept="image/jpeg,image/png,image/webp" data-shrink x-on:shrinking="busy = true; failed = false" wire:model="picture">
                            </label>
                            <p class="emsg" role="alert" x-show="failed" x-cloak>{{ __('portal.pay.uploadFailed') }}</p>
                            @error('picture') <p class="emsg" role="alert">{{ $message }}</p> @enderror
                            <div class="fld">
                                <label class="lbl" for="pay-note">{{ __('portal.pay.note') }}</label>
                                <input class="inp" id="pay-note" type="text" wire:model="note" maxlength="490">
                            </div>
                            <div class="fa-two">
                                <button class="btn btn-primary" type="submit" x-bind:disabled="busy" wire:loading.attr="disabled" wire:target="send">{{ __('portal.pay.send') }}</button>
                                <button class="btn btn-quiet" type="button" wire:click="cancel">{{ __('portal.orders.back') }}</button>
                            </div>
                        </form>
                    @else
                        <div class="fa-two">
                            <button class="btn btn-primary" type="button" wire:click="choose('{{ $request->ulid }}')">{{ __('portal.pay.sendPicture') }}</button>
                            <a class="btn btn-quiet" href="{{ route('filament.portal.payment-paper', [$ulid, 'request', $request->ulid]) }}">{{ __('portal.pay.request') }}</a>
                        </div>
                    @endif
                </article>
            @endforeach

            @if ($owed->isNotEmpty() && ($ways || $instructions))
                <div class="fa-card">
                    <h3 class="fa-day">{{ __('portal.pay.how') }}</h3>
                    @foreach ($ways as $key => $value)
                        <span class="fa-between"><span>{{ __('portal.pay.way.'.$key) }}</span><bdi class="fa-copy">{{ SpacedNumbers::html($value) }}</bdi></span>
                    @endforeach
                    @if ($instructions)
                        <p class="fa-text">{{ SpacedNumbers::html($instructions) }}</p>
                    @endif
                </div>
            @endif

            <div class="fa-card">
                <h3 class="fa-day">{{ __('portal.pay.schedule') }}</h3>
                @foreach ($milestones as $row)
                    <div wire:key="row-{{ $row->ulid }}">
                        <span class="fa-between"><span>{{ $row->name }}</span><b>{{ $money($row->amount) }}</b></span>
                        {{-- Ready is the office's word. To the customer it has not been asked for yet. --}}
                        <span class="fa-muted">{{ __('portal.pay.state.'.($row->state() === MilestoneState::Ready ? MilestoneState::Waiting : $row->state())->value) }}</span>
                    </div>
                @endforeach
            </div>

            @if ($payments->isNotEmpty())
                <div class="fa-card">
                    <h3 class="fa-day">{{ __('portal.pay.receipts') }}</h3>
                    @foreach ($payments as $payment)
                        <a class="fa-between fa-receipt" wire:key="paid-{{ $payment->ulid }}" href="{{ route('filament.portal.payment-paper', [$ulid, 'receipt', $payment->ulid]) }}">
                            <span>{{ $date($payment->paid_on) }} — {{ __('portal.pay.method.'.$payment->method->value) }}@if ($payment->reversed_at) — {{ __('portal.pay.reversed') }}@endif</span>
                            <b>{{ $money($payment->amount) }}</b>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>

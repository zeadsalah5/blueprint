{{-- What the QR code on a certificate opens. It says nothing about whose home it is. --}}
@php($date = fn ($value): string => $value->locale(app()->getLocale())->isoFormat('D MMMM YYYY'))
<x-layouts.document :title="__('aftercare.check.title', ['reference' => $warranty->reference])">
    <div class="col wr">
        <header class="col" style="gap: 12px">
            <span class="eyebrow">{{ __('aftercare.paper.title') }}</span>
            <h1 class="t-h2" style="margin: 0"><bdi>{{ $warranty->reference }}</bdi></h1>
        </header>

        <div @class(['qt-msg', 'is-ok' => $state === 'valid', 'is-warn' => $state !== 'valid'])>
            <x-ui.icon :name="['valid' => 'check', 'ended' => 'clock', 'cancelled' => 'info'][$state]" />
            <p>{{ __('aftercare.check.'.$state) }}</p>
        </div>

        <p style="margin: 0">{{ __('aftercare.check.from', ['company' => $warranty->company['name'] ?? __('brand'), 'date' => $date($warranty->starts_on)]) }}</p>

        <section class="card col" style="gap: 0" aria-labelledby="items">
            <h2 class="t-h4" id="items" style="margin: 0 0 8px">{{ __('aftercare.paper.items') }}</h2>
            @foreach ($warranty->items as $item)
                <div class="wr-row">
                    <div class="col" style="gap: 2px">
                        <strong>{{ $item->name }}</strong>
                        <span class="t-small t-muted">{{ trans_choice('aftercare.months', $item->months, ['count' => $item->months]) }}</span>
                    </div>
                    <span class="t-small">{{ __($item->isCoveredOn($today) ? 'aftercare.until' : 'aftercare.ended', ['date' => $date($item->ends_on)]) }}</span>
                </div>
            @endforeach
        </section>

        <p class="t-small t-muted" style="margin: 0">{{ __('aftercare.check.compare') }}</p>
    </div>
</x-layouts.document>

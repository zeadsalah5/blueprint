{{-- An estimate's bottom line, always with the note that it is not a quotation. --}}
@props(['result'])

<div class="col" style="gap: 6px">
    <p class="t-small t-muted" style="margin: 0">{{ __('calc.total') }}</p>
    <p class="t-h3" style="margin: 0">{{ \Finishing\Pricing\Support\PriceText::range($result->totalMin, $result->totalMax) }}</p>
    <p class="t-small t-muted" style="margin: 0">{{ __('calc.rangeNote') }}</p>
</div>

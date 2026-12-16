{{--
    One verified company statistic.

    Only ever rendered from `CompanySettings::publishedStats()`, so there is no
    path by which an unverified number reaches this component — the brand rule
    is enforced in the data, not here.
--}}
@props([
    'stat',
])

<div class="met">
    <dt class="t-small t-bold">{{ __($stat->labelKey()) }}</dt>
    <dd style="margin: 0; order: -1" class="met-v">{{ number_format($stat->value) }}</dd>
    <dd class="t-caption t-muted" style="margin: 0">{{ __($stat->noteKey()) }}</dd>
</div>

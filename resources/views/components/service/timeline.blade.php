{{--
    The vertical execution-stages timeline.

    The duration tag appears only for a stage the editor gave a real number of
    days; the rest show no duration at all, because the real figure depends on
    area and level and belongs in the customer's quote, not in a promise on a
    page.
--}}
@props([
    'stages' => [],
])

@if ($stages !== [])
    <ol {{ $attributes->class('tl') }}>
        @foreach ($stages as $stage)
            <li class="tl-i">
                <span class="tl-n">{{ $stage->label() }}</span>
                <div style="display: flex; flex-direction: column; gap: 8px; padding-top: 10px">
                    <div class="row row-wrap" style="gap: 12px">
                        <h3 class="t-h4">{{ $stage->title }}</h3>
                        @if ($stage->durationDays !== null)
                            <span class="tag tag-line">
                                <x-ui.icon name="clock" size="sm" />
                                {{ trans_choice('serviceDetail.durationDays', $stage->durationDays, ['count' => $stage->durationDays]) }}
                            </span>
                        @endif
                    </div>

                    @if ($stage->text)<p class="t-body t-small">{{ $stage->text }}</p>@endif

                    @if ($stage->output)
                        <p class="t-small row" style="gap: 8px; color: var(--color-brand); font-weight: 600">
                            <x-ui.icon name="file" size="sm" />{{ __('serviceDetail.stOut') }}: {{ $stage->output }}
                        </p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif

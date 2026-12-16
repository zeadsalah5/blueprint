{{--
    The horizontal process timeline. The connecting line is a pseudo-element on
    the list, so it can never fall out of step with the number of steps, and it
    turns vertical below 760px where a seven-column row cannot read.
--}}
@props([
    'steps' => [],
])

@if ($steps !== [])
    <ol {{ $attributes->class('proc')->merge(['style' => '--steps: '.count($steps)]) }}>
        @foreach ($steps as $step)
            <li class="proc-i">
                <span class="proc-n">{{ $step->label() }}</span>
                <div>
                    <h3 class="t-h4" style="font-size: 17px">{{ $step->title }}</h3>
                    @if ($step->text)<p class="t-small t-muted" style="margin-top: 4px">{{ $step->text }}</p>@endif
                </div>
            </li>
        @endforeach
    </ol>
@endif

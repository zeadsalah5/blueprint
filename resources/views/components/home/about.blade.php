{{--
    The "who we are" band: an image pair, the company's own words, the quote
    and the numbered approach.

    Every piece is optional and the band itself disappears when there is no
    title — an editor who has written nothing gets no empty section.
--}}
@props([
    'title' => null,
    'text' => null,
    'quote' => null,
    'steps' => [],
    'eyebrow' => null,
    'images' => null,
])

@if ($title || $text)
    <section class="sec bg-sand" id="about">
        <div class="wrap g g12 t-stack" style="gap: 56px; align-items: center">
            <div class="about-m" style="grid-column: span 6">
                <x-ui.figure class="zoom" variant="v6" :image="$images?->aboutMain" :ratio="0.78" width="592" style="height: 640px; border-radius: var(--radius-2xl)" />
                <x-ui.figure class="about-s" variant="v9" :image="$images?->aboutSide" :ratio="1.6" width="233" />
                <div class="about-f hide-m" aria-hidden="true"></div>
            </div>

            <div style="grid-column: 8 / span 5; display: flex; flex-direction: column; gap: 24px">
                @if ($eyebrow)<span class="eyebrow">{{ $eyebrow }}</span>@endif

                @if ($title)<h2 class="t-h1">{{ $title }}</h2>@endif
                @if ($text)<p class="t-lead">{{ $text }}</p>@endif
                @if ($quote)<blockquote class="about-q">{{ $quote }}</blockquote>@endif

                @if ($steps !== [])
                    <ol class="col">
                        @foreach ($steps as $step)
                            <li class="about-step">
                                <span class="n clay-text">{{ $step->label() }}</span>
                                <span>
                                    <b class="t-h4" style="display: block; font-size: 18px">{{ $step->title }}</b>
                                    @if ($step->text)<span class="t-body t-small">{{ $step->text }}</span>@endif
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    </section>
@endif

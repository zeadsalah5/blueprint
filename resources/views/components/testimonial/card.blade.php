{{--
    A client's words.

    Nothing reaches this component that the Testimonial model has not
    cleared: approved, consented and attached to real work (ADR 13). The
    rating is drawn only when the client gave one — five stars by default
    would be exactly the invented review the brand rules forbid.
--}}
@props(['quote'])

<figure class="card" style="padding: 28px; display: flex; flex-direction: column; gap: 14px; margin: 0">
    @if ($quote['rating'] !== null)
        <p class="row" style="gap: 2px" aria-label="{{ $quote['rating'] }}/5">
            @for ($i = 0; $i < $quote['rating']; $i++)
                <x-ui.icon name="star" size="sm" class="clay-text" />
            @endfor
        </p>
    @endif

    <blockquote class="t-body" style="margin: 0">{{ $quote['body'] }}</blockquote>
    <figcaption class="t-small t-bold">{{ $quote['name'] }}</figcaption>
</figure>

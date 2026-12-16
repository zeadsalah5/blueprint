{{--
    The material comparison table: categories down, quality tiers across.

    An empty cell is an empty cell. The company publishes the products it
    actually offers, and a tier with nothing in a category shows nothing rather
    than a plausible-sounding product name.

    Wrapped in a horizontally scrollable div because on a phone a four-column
    table cannot be anything else and squeezing it would make it unreadable.
--}}
@props([
    'heads' => [],
    'rows' => [],
])

@if ($rows !== [])
    <div class="tblw">
        <table class="mtbl">
            <thead>
                <tr>
                    @foreach ($heads as $head)
                        <th scope="col">{{ $head }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <th scope="row">{{ $row->category }}</th>
                        @foreach ($row->cells as $cell)
                            <td>{{ $cell ?? '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

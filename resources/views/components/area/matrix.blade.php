{{--
    The service-group availability table.

    "Available" where the company has that group switched on in a region, "on
    request" everywhere else — not a cross. The company will quote outside its
    published coverage; it simply has no landing page there.
--}}
@props([
    'regions' => [],
    'matrix' => [],
])

@if ($matrix !== [] && $regions !== [])
    <div class="tblw">
        <table class="mtbl">
            <thead>
                <tr>
                    <th scope="col">{{ __('areas.mxH') }}</th>
                    @foreach ($regions as $region)
                        <th scope="col">{{ $region->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($matrix as $row)
                    <tr>
                        <th scope="row">{{ $row['group'] }}</th>
                        @foreach ($row['cells'] as $cell)
                            <td>
                                <span class="row t-small"
                                      style="gap: 8px; font-weight: 600; color: {{ $cell ? 'var(--color-success)' : 'var(--color-stone-500)' }}">
                                    <x-ui.icon :name="$cell ? 'check' : 'minus'" size="sm" />
                                    {{ $cell ? __('areas.mxY') : __('areas.mxR') }}
                                </span>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

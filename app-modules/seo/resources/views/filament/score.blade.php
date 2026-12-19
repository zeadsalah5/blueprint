{{--
    The checklist. Each line says what it measured, because a line that only
    says "no" gets ignored and one that says "43 of 70 characters" gets fixed.
--}}
<div style="display: flex; flex-direction: column; gap: 8px;">
    @foreach ($score->items as $item)
        <div style="display: flex; gap: 10px; align-items: flex-start;">
            <span style="flex: none; width: 18px; height: 18px; border-radius: 50%; display: grid; place-items: center; font-size: 11px; color: #fff; background: {{ $item['passed'] ? '#287A5B' : '#B7791F' }};">
                {{ $item['passed'] ? '✓' : '!' }}
            </span>
            <span style="font-size: 13px; line-height: 1.5;">
                <b>{{ $item['label'] }}</b>
                <span style="color: #5E645E;">— {{ $item['detail'] }}</span>
            </span>
        </div>
    @endforeach
</div>

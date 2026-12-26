{{-- Photos of a problem or of a visit. Each opens at full size. --}}
@php($record = $getRecord())
<div style="display: flex; flex-wrap: wrap; gap: .5rem">
    @foreach ($record->photos as $photo)
        <a href="{{ $photo->url(1600) }}" target="_blank" rel="noopener">
            <img src="{{ $photo->url(400) }}" alt="{{ ($of === 'visit' ? 'صورة من الزيارة ' : 'صورة المشكلة ').$loop->iteration }}" width="120" height="120" loading="lazy" style="width: 120px; height: 120px; object-fit: cover; border-radius: .5rem">
        </a>
    @endforeach
</div>

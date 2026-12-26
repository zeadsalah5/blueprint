{!! $body !!}
@if ($url && $button)

{!! $button !!}: {!! $url !!}
@endif
@if ($note)

{!! $note !!}
@endif
@if ($stop)

{!! __('notify.stop.link') !!}: {!! $stop !!}
@endif

{!! __('brand') !!}

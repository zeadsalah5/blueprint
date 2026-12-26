<x-mail::message>
{{ __('aftercare.mail.check.body') }}

@foreach ($checks as $check)
- {{ $check }}
@endforeach

{{ __('aftercare.mail.check.how') }}

<x-mail::button :url="$url">
{{ __('aftercare.mail.check.button') }}
</x-mail::button>

[{{ __('aftercare.mail.check.stop') }}]({{ $stop }})
</x-mail::message>

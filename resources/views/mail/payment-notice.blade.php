<x-mail::message>
{{ __('portal.mail.pay.'.$kind.'.body', ['reference' => $request->reference, 'project' => $request->project->reference]) }}

<x-mail::button :url="$url">
{{ __('portal.mail.pay.button') }}
</x-mail::button>

{{ __('portal.mail.pay.safety') }}
</x-mail::message>

<x-mail::message>
{{ ['scheduled' => 'اتحددلك زيارة صيانة', 'moved' => 'ميعاد زيارة الصيانة بقى', 'cancelled' => 'زيارة الصيانة دي اتلغت، ميعادها كان'][$kind] }}: {{ $visit->starts_at->timezone('Africa/Cairo')->locale('ar')->isoFormat('dddd D MMMM، h:mm a') }}

{{ $visit->request->category }}، المشروع {{ $visit->request->project_reference }}.

@if ($kind !== 'cancelled')
<x-mail::button :url="$url">
فتح تطبيق الموقع
</x-mail::button>
@endif
</x-mail::message>

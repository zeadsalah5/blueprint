<x-mail::message>
{{ $project->customer->name }} كتب لك رسالة في مشروع {{ $project->reference }}. الرد من تبويب «الرسائل» في صفحة المشروع.

<x-mail::button :url="$url">
فتح المشروع
</x-mail::button>
</x-mail::message>

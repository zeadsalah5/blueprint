<x-mail::message>
{{ $news->label() }} من {{ $request->customer->name }} على المشروع {{ $request->project_reference }}: {{ $request->category }} ({{ $request->urgency->label() }}، {{ $request->coverage->label() }}).

الحالة دلوقتي: {{ $request->status->label() }}.

<x-mail::button :url="$url">
فتح الطلب
</x-mail::button>
</x-mail::message>

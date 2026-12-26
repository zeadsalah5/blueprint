<x-mail::message>
{{ $proof->project->customer->name }} بعت صورة تحويل على المطالبة {{ $proof->request->reference }}. راجع الحساب الأول، وبعدها أكّد أو ارفض من صفحة المستحقات.

<x-mail::button :url="$url">
فتح المستحقات
</x-mail::button>
</x-mail::message>

<div wire:poll.60s.visible>
    @if ($unread !== null)
        <a class="fa-link fa-bell" href="{{ route('filament.portal.notifications') }}" aria-label="{{ $unread > 0 ? trans_choice('notify.bellCount', $unread, ['count' => $unread]) : __('notify.title') }}">
            <x-ui.icon name="bell" :size="22" />
            @if ($unread > 0)<span class="fa-count" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
        </a>
    @endif
</div>

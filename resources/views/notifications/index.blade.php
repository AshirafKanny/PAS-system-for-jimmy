<x-layouts.app title="Notifications">
    <x-page-header title="Notifications" />

    <div class="card">
        @forelse ($notifications as $notification)
            @php($data = $notification->data)
            <div @class(['p-3 border-bottom', 'notification-unread' => $unreadIds->contains($notification->id)])>
                <div class="d-flex justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold">
                            {{ $data['title'] ?? 'Update' }}
                            @if ($unreadIds->contains($notification->id))
                                <span class="badge text-bg-primary ms-1">New</span>
                            @endif
                        </div>
                        <div>{{ $data['message'] ?? '' }}</div>
                        @if (! empty($data['reason']))
                            <div class="small text-muted mt-1">Reason given: {{ $data['reason'] }}</div>
                        @endif
                        @if (! empty($data['url']))
                            <a href="{{ $data['url'] }}" class="small">View appointment {{ $data['reference'] ?? '' }}</a>
                        @endif
                    </div>
                    <time class="small text-muted text-nowrap" datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->format('j M Y H:i') }}">
                        {{ $notification->created_at->diffForHumans() }}
                    </time>
                </div>
            </div>
        @empty
            <x-empty-state icon="bell" title="No notifications yet">
                You will see updates here when an appointment is confirmed, changed or cancelled.
            </x-empty-state>
        @endforelse
    </div>

    <div class="mt-3">{{ $notifications->links() }}</div>
</x-layouts.app>

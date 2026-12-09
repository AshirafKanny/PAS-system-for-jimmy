@props(['changes', 'showActor' => true])
<ul class="timeline">
    @foreach ($changes as $change)
        <li>
            <div class="small text-muted">{{ $change->created_at->format('j M Y, H:i') }}</div>
            <div>
                @if ($change->from_status === null)
                    Booked for {{ $change->to_starts_at?->format('D j M, H:i') }} &mdash; <x-status-badge :status="$change->to_status" />
                @elseif ($change->isReschedule())
                    Moved from {{ $change->from_starts_at->format('D j M, H:i') }} to {{ $change->to_starts_at->format('D j M, H:i') }}
                    @if ($change->from_status !== $change->to_status)
                        &mdash; now <x-status-badge :status="$change->to_status" />
                    @endif
                @else
                    <x-status-badge :status="$change->from_status" /> <i class="bi bi-arrow-right mx-1" aria-label="to"></i> <x-status-badge :status="$change->to_status" />
                @endif
            </div>
            @if ($showActor && $change->actor)
                <div class="small text-muted">by {{ $change->actor->name }}</div>
            @elseif ($showActor && $change->changed_by === null)
                <div class="small text-muted">by the system</div>
            @endif
            @if ($change->reason)
                <div class="small">Reason: {{ $change->reason }}</div>
            @endif
        </li>
    @endforeach
</ul>

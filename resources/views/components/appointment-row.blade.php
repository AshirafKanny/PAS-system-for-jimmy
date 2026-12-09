@props(['appointment', 'href', 'showPatient' => false])
<a href="{{ $href }}" class="appointment-row">
    <span class="date-chip" aria-hidden="true">
        <span class="date-chip-month">{{ $appointment->starts_at->format('M') }}</span>
        <span class="date-chip-day">{{ $appointment->starts_at->format('j') }}</span>
    </span>
    <span class="appointment-row-main">
        <span class="fw-semibold d-block text-truncate">
            {{ $showPatient ? $appointment->patient->name : $appointment->service->name }}
        </span>
        <span class="small text-muted d-block text-truncate">
            {{ $appointment->starts_at->format('D j M, H:i') }}
            &middot; {{ $showPatient ? $appointment->service->name : $appointment->reference }}
        </span>
    </span>
    <x-status-badge :status="$appointment->status" />
</a>

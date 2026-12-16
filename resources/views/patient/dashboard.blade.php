@php($next = $upcoming->first())
<x-layouts.app title="Overview">
    <div class="dash-hero mb-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6">
                <p class="dash-hero-eyebrow mb-1">{{ now()->format('l j F Y') }}</p>
                <h1 class="mb-2">Hello, {{ Str::before(auth()->user()->name, ' ') }}</h1>
                <p class="mb-3">{{ $next ? 'Here is your next appointment.' : 'You have no upcoming appointments. Book one in a few steps.' }}</p>
                <a href="{{ route('patient.book') }}" class="btn btn-light"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Book an appointment</a>
            </div>
            @if ($next)
                <div class="col-lg-6">
                    <a href="{{ route('patient.appointments.show', $next) }}" class="next-appointment">
                        <span class="date-chip date-chip-lg" aria-hidden="true">
                            <span class="date-chip-month">{{ $next->starts_at->format('M') }}</span>
                            <span class="date-chip-day">{{ $next->starts_at->format('j') }}</span>
                        </span>
                        <span class="min-w-0 flex-grow-1">
                            <span class="d-block fw-semibold fs-5">{{ $next->starts_at->format('l j F, H:i') }}</span>
                            <span class="d-block small text-truncate">{{ $next->service->name }} &middot; {{ $next->reference }}</span>
                            <span class="d-block small mt-1">{{ $next->starts_at->diffForHumans() }}</span>
                        </span>
                        <x-status-badge :status="$next->status" />
                    </a>
                </div>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <x-kpi label="Upcoming" :value="$upcoming->count()" icon="calendar2-week" tone="teal" />
        </div>
        <div class="col-6 col-md-4">
            <x-kpi label="Awaiting confirmation" :value="$pendingCount" icon="hourglass-split" tone="amber" />
        </div>
        <div class="col-12 col-md-4">
            <x-kpi label="Appointments attended" :value="$attendedCount" icon="person-check" tone="blue" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <span>Upcoming appointments</span>
                    <a href="{{ route('patient.appointments.index', ['tab' => 'past']) }}" class="small">Past appointments</a>
                </div>
                @forelse ($upcoming as $appointment)
                    <x-appointment-row :appointment="$appointment" :href="route('patient.appointments.show', $appointment)" />
                @empty
                    <x-empty-state icon="calendar" title="You have no upcoming appointments">
                        <a href="{{ route('patient.book') }}" class="btn btn-primary btn-sm mt-2">Book an appointment</a>
                    </x-empty-state>
                @endforelse
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <span>New notifications</span>
                    <a href="{{ route('notifications.index') }}" class="small">View all</a>
                </div>
                @forelse ($notifications as $notification)
                    <div class="px-4 py-3 border-bottom small">
                        <div class="fw-semibold">{{ $notification->data['title'] ?? 'Update' }}</div>
                        <div class="text-muted">{{ $notification->data['message'] ?? '' }}</div>
                        <div class="text-muted mt-1">{{ $notification->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <x-empty-state icon="bell" title="You're all caught up" />
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>

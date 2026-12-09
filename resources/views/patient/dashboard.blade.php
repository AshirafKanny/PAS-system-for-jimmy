@php($next = $upcoming->first())
<x-layouts.app title="Overview">
    <x-page-header :title="'Hello, '.Str::before(auth()->user()->name, ' ')" subtitle="Your appointments at a glance.">
        <x-slot:actions>
            <a href="{{ route('patient.book') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Book an appointment</a>
        </x-slot:actions>
    </x-page-header>

    @if ($next)
        <div class="card mb-4 border-primary-subtle">
            <div class="card-body p-4 d-flex flex-column flex-md-row gap-3 align-items-md-center">
                <span class="stat"><span class="stat-icon" aria-hidden="true"><i class="bi bi-calendar-event"></i></span></span>
                <div class="flex-grow-1">
                    <div class="small text-muted fw-medium">Your next appointment</div>
                    <div class="h5 mb-1">{{ $next->starts_at->format('l j F, H:i') }}</div>
                    <div class="text-muted small">{{ $next->service->name }} &middot; Reference <span class="font-tabular">{{ $next->reference }}</span></div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <x-status-badge :status="$next->status" />
                    <a href="{{ route('patient.appointments.show', $next) }}" class="btn btn-outline-secondary">View details</a>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <x-stat label="Upcoming" :value="$upcoming->count()" icon="calendar2-week" />
        </div>
        <div class="col-6 col-md-4">
            <x-stat label="Awaiting confirmation" :value="$pendingCount" icon="hourglass-split" tone="warning" />
        </div>
        <div class="col-12 col-md-4">
            <x-stat label="Appointments attended" :value="$attendedCount" icon="check2-circle" tone="success" />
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

<x-layouts.app title="Overview">
    <x-page-header :title="'Hello, '.auth()->user()->name">
        <x-slot:actions>
            <a href="{{ route('patient.book') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Book an appointment</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
            <div class="card stat"><div class="card-body">
                <div class="stat-label">Upcoming</div>
                <div class="stat-value">{{ $upcoming->count() }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card stat"><div class="card-body">
                <div class="stat-label">Awaiting confirmation</div>
                <div class="stat-value">{{ $pendingCount }}</div>
            </div></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card stat"><div class="card-body">
                <div class="stat-label">Appointments attended</div>
                <div class="stat-value">{{ $attendedCount }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <span>Upcoming appointments</span>
                    <a href="{{ route('patient.appointments.index', ['tab' => 'past']) }}" class="fw-normal small">Past appointments</a>
                </div>
                @forelse ($upcoming as $appointment)
                    <a href="{{ route('patient.appointments.show', $appointment) }}" class="list-group-item list-group-item-action p-3 border-bottom d-flex justify-content-between align-items-center gap-3 text-body">
                        <div>
                            <div class="fw-semibold">{{ $appointment->starts_at->format('l j F, H:i') }}</div>
                            <div class="small text-muted">{{ $appointment->service->name }} &middot; {{ $appointment->reference }}</div>
                        </div>
                        <x-status-badge :status="$appointment->status" />
                    </a>
                @empty
                    <x-empty-state icon="calendar" title="You have no upcoming appointments">
                        <a href="{{ route('patient.book') }}">Book an appointment</a>
                    </x-empty-state>
                @endforelse
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <span>New notifications</span>
                    <a href="{{ route('notifications.index') }}" class="fw-normal small">All</a>
                </div>
                @forelse ($notifications as $notification)
                    <div class="p-3 border-bottom small">
                        <div class="fw-semibold">{{ $notification->data['title'] ?? 'Update' }}</div>
                        <div class="text-muted">{{ $notification->data['message'] ?? '' }}</div>
                    </div>
                @empty
                    <p class="p-3 mb-0 small text-muted">Nothing new.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>

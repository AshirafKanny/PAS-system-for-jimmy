<x-layouts.app title="Today">
    <x-page-header title="Today" :subtitle="now()->format('l j F Y')">
        <x-slot:actions>
            <a href="{{ route('staff.schedule', ['view' => 'day']) }}" class="btn btn-outline-secondary"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>Day schedule</a>
            <a href="{{ route('staff.appointments.index', ['status' => 'pending']) }}" class="btn btn-primary">Review requests</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-stat label="Booked today" :value="$counts['today']" icon="calendar-day" /></div>
        <div class="col-6 col-lg-3"><x-stat label="Still to attend" :value="$counts['confirmed']" icon="hourglass-split" tone="info" /></div>
        <div class="col-6 col-lg-3"><x-stat label="Attended" :value="$counts['completed']" icon="check2-circle" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-stat label="No-shows" :value="$counts['no_show']" icon="person-x" tone="danger" /></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card mb-4">
                <div class="card-header">Today's appointments</div>
                @if ($today->isEmpty())
                    <x-empty-state icon="calendar" title="No appointments today" />
                @else
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr><th scope="col">Time</th><th scope="col">Patient</th><th scope="col">Service</th><th scope="col">Status</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($today as $appointment)
                                    <tr>
                                        <td class="font-tabular"><a href="{{ route('staff.appointments.show', $appointment) }}">{{ $appointment->starts_at->format('H:i') }}</a></td>
                                        <td>{{ $appointment->patient->name }}</td>
                                        <td>{{ $appointment->service->name }}</td>
                                        <td><x-status-badge :status="$appointment->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($awaitingAttendance->isNotEmpty())
                <div class="card mb-4">
                    <div class="card-header">Attendance not yet recorded</div>
                    <ul class="list-group list-group-flush">
                        @foreach ($awaitingAttendance as $appointment)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                <a href="{{ route('staff.appointments.show', $appointment) }}">
                                    {{ $appointment->starts_at->format('D j M, H:i') }} &middot; {{ $appointment->patient->name }}
                                </a>
                                <form method="POST" action="{{ route('staff.appointments.attendance', $appointment) }}" class="d-flex gap-1">
                                    @csrf
                                    <button name="outcome" value="completed" class="btn btn-sm btn-outline-success">Attended</button>
                                    <button name="outcome" value="no_show" class="btn btn-sm btn-outline-danger">No-show</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="col-xl-5">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between">
                    <span>Requests awaiting review <span class="badge text-bg-warning ms-1">{{ $pendingTotal }}</span></span>
                    <a href="{{ route('staff.appointments.index', ['status' => 'pending']) }}" class="small">View all</a>
                </div>
                @if ($pending->isEmpty())
                    <x-empty-state icon="check2-circle" title="No requests waiting" />
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($pending as $appointment)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between gap-2">
                                    <a href="{{ route('staff.appointments.show', $appointment) }}" class="fw-semibold">{{ $appointment->patient->name }}</a>
                                    <span class="small text-muted font-tabular">{{ $appointment->reference }}</span>
                                </div>
                                <div class="small text-muted">{{ $appointment->service->name }} &middot; {{ $appointment->starts_at->format('D j M, H:i') }}</div>
                                <form method="POST" action="{{ route('staff.appointments.confirm', $appointment) }}" class="mt-2">
                                    @csrf
                                    <button class="btn btn-sm btn-primary">Confirm</button>
                                    <a href="{{ route('staff.appointments.show', $appointment) }}" class="btn btn-sm btn-link">Review</a>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="card">
                <div class="card-header">Cancellations and changes (last 7 days)</div>
                @if ($recentChanges->isEmpty())
                    <p class="p-3 mb-0 small text-muted">No cancellations or changes.</p>
                @else
                    <ul class="list-group list-group-flush small">
                        @foreach ($recentChanges as $change)
                            <li class="list-group-item">
                                <a href="{{ route('staff.appointments.show', $change->appointment) }}">{{ $change->appointment->reference }}</a>
                                &middot; {{ $change->appointment->patient->name }}
                                <div class="text-muted">
                                    @if ($change->isReschedule())
                                        Moved to {{ $change->to_starts_at->format('D j M, H:i') }}
                                    @else
                                        {{ $change->to_status->label() }}
                                    @endif
                                    by {{ $change->actor?->is($change->appointment->patient) ? 'patient' : ($change->actor?->name ?? 'system') }},
                                    {{ $change->created_at->diffForHumans() }}
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>

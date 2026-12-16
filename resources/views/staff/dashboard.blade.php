@use('App\Enums\AppointmentStatus')
@use('App\Support\Charts')
@php
    $done = $counts['completed'] + $counts['no_show'];
    $progress = $counts['today'] > 0 ? (int) round($done / $counts['today'] * 100) : 0;
    $progressChart = Charts::doughnut([
        ['label' => 'Attended', 'value' => $counts['completed'], 'color' => Charts::BLUE],
        ['label' => 'No-show', 'value' => $counts['no_show'], 'color' => Charts::ROSE],
        ['label' => 'Still to come', 'value' => max(0, $counts['today'] - $done), 'color' => '#e3eaee'],
    ]);
    $next = $today->first(fn ($a) => $a->status->isActive() && $a->ends_at->isFuture());
@endphp
<x-layouts.app title="Today">
    <div class="dash-hero mb-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <p class="dash-hero-eyebrow mb-1">{{ now()->format('l j F Y') }}</p>
                <h1 class="mb-2">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ Str::before(auth()->user()->name, ' ') }}</h1>
                <p class="mb-3">
                    @if ($counts['today'] === 0)
                        There are no appointments booked for today.
                    @else
                        {{ $counts['today'] }} {{ Str::plural('appointment', $counts['today']) }} today.
                        @if ($next)
                            Next: <strong>{{ $next->starts_at->format('H:i') }}</strong>, {{ $next->patient->name }} ({{ $next->service->name }}).
                        @endif
                    @endif
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('staff.appointments.index', ['status' => 'pending']) }}" class="btn btn-light">
                        Review requests @if ($pendingTotal > 0)<span class="badge text-bg-warning ms-1">{{ $pendingTotal }}</span>@endif
                    </a>
                    <a href="{{ route('staff.schedule', ['view' => 'day']) }}" class="btn btn-outline-light"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i>Day schedule</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-progress">
                    <div class="donut-wrap donut-sm">
                        <div class="chart-box chart-box-donut-sm">
                            <canvas data-chart="{{ json_encode($progressChart) }}" role="img" aria-label="Today's progress: {{ $done }} of {{ $counts['today'] }} appointments have an outcome recorded."></canvas>
                        </div>
                        <div class="donut-center" aria-hidden="true">
                            <span class="donut-value">{{ $progress }}%</span>
                            <span class="donut-label">done</span>
                        </div>
                    </div>
                    <ul class="hero-progress-list">
                        <li><span class="legend-dot legend-completed" aria-hidden="true"></span>Attended <strong class="font-tabular">{{ $counts['completed'] }}</strong></li>
                        <li><span class="legend-dot legend-no_show" aria-hidden="true"></span>No-show <strong class="font-tabular">{{ $counts['no_show'] }}</strong></li>
                        <li><span class="legend-dot legend-upcoming" aria-hidden="true"></span>Still to come <strong class="font-tabular">{{ max(0, $counts['today'] - $done) }}</strong></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><x-kpi label="Booked today" :value="$counts['today']" icon="calendar-day" tone="teal" /></div>
        <div class="col-6 col-xl-3"><x-kpi label="Still to attend" :value="$counts['confirmed']" icon="hourglass-split" tone="amber" /></div>
        <div class="col-6 col-xl-3"><x-kpi label="Attended" :value="$counts['completed']" icon="person-check" tone="blue" /></div>
        <div class="col-6 col-xl-3"><x-kpi label="No-shows" :value="$counts['no_show']" icon="person-x" tone="rose" /></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card mb-4">
                <div class="card-header">
                    <span>Today's appointments</span>
                    <a href="{{ route('staff.schedule', ['view' => 'day']) }}" class="small">Day view</a>
                </div>
                @if ($today->isEmpty())
                    <x-empty-state icon="calendar" title="No appointments today" />
                @else
                    <ul class="day-timeline">
                        @foreach ($today as $appointment)
                            <li @class(['is-past' => $appointment->ends_at->isPast(), 'is-now' => $appointment->starts_at->isPast() && $appointment->ends_at->isFuture()])>
                                <span class="day-time font-tabular">{{ $appointment->starts_at->format('H:i') }}</span>
                                <span class="day-marker legend-{{ $appointment->status->value }}" aria-hidden="true"></span>
                                <a href="{{ route('staff.appointments.show', $appointment) }}" class="day-body">
                                    <span class="fw-semibold d-block text-truncate">{{ $appointment->patient->name }}</span>
                                    <span class="small text-muted d-block text-truncate">{{ $appointment->service->name }} &middot; {{ $appointment->starts_at->format('H:i') }}–{{ $appointment->ends_at->format('H:i') }}</span>
                                </a>
                                <x-status-badge :status="$appointment->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($awaitingAttendance->isNotEmpty())
                <div class="card mb-4">
                    <div class="card-header">
                        <div>
                            <div>Attendance not yet recorded</div>
                            <div class="card-subtitle">Past confirmed appointments without an outcome</div>
                        </div>
                    </div>
                    <ul class="list-group list-group-flush">
                        @foreach ($awaitingAttendance as $appointment)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                <a href="{{ route('staff.appointments.show', $appointment) }}" class="text-body">
                                    <span class="fw-semibold">{{ $appointment->patient->name }}</span>
                                    <span class="small text-muted d-block">{{ $appointment->starts_at->format('D j M, H:i') }} &middot; {{ $appointment->service->name }}</span>
                                </a>
                                <form method="POST" action="{{ route('staff.appointments.attendance', $appointment) }}" class="d-flex gap-1">
                                    @csrf
                                    <button name="outcome" value="completed" class="btn btn-sm btn-soft-blue"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Attended</button>
                                    <button name="outcome" value="no_show" class="btn btn-sm btn-soft-rose">No-show</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="col-xl-5">
            <div class="card mb-4">
                <div class="card-header">
                    <div>
                        <div>Next 7 days</div>
                        <div class="card-subtitle">{{ $upcomingTotal }} booked {{ Str::plural('appointment', $upcomingTotal) }}</div>
                    </div>
                    <a href="{{ route('staff.schedule', ['view' => 'week']) }}" class="small">Week view</a>
                </div>
                <div class="card-body">
                    @if ($upcomingTotal === 0)
                        <x-empty-state icon="calendar-week" title="Nothing booked for the next 7 days" />
                    @else
                        <div class="chart-box chart-box-sm">
                            <canvas data-chart="{{ json_encode($upcomingChart) }}" role="img" aria-label="Stacked bar chart of confirmed and pending appointments for each of the next 7 days."></canvas>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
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
                                    <a href="{{ route('staff.appointments.show', $appointment) }}" class="fw-semibold text-body">{{ $appointment->patient->name }}</a>
                                    <span class="small text-muted font-tabular">{{ $appointment->reference }}</span>
                                </div>
                                <div class="small text-muted">{{ $appointment->service->name }} &middot; {{ $appointment->starts_at->format('D j M, H:i') }}</div>
                                <form method="POST" action="{{ route('staff.appointments.confirm', $appointment) }}" class="mt-2 d-flex gap-1">
                                    @csrf
                                    <button class="btn btn-sm btn-primary">Confirm</button>
                                    <a href="{{ route('staff.appointments.show', $appointment) }}" class="btn btn-sm btn-outline-secondary">Review</a>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="card">
                <div class="card-header">Cancellations and changes <span class="small text-muted fw-normal">last 7 days</span></div>
                @if ($recentChanges->isEmpty())
                    <x-empty-state icon="arrow-repeat" title="No cancellations or changes" />
                @else
                    <ul class="activity-list">
                        @foreach ($recentChanges as $change)
                            <li>
                                <span class="activity-dot legend-{{ $change->isReschedule() ? 'confirmed' : $change->to_status->value }}" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <div class="text-truncate">
                                        <a href="{{ route('staff.appointments.show', $change->appointment) }}" class="font-tabular">{{ $change->appointment->reference }}</a>
                                        &middot; {{ $change->appointment->patient->name }}
                                    </div>
                                    <div class="small text-muted">
                                        @if ($change->isReschedule())
                                            Moved to {{ $change->to_starts_at->format('D j M, H:i') }}
                                        @else
                                            {{ $change->to_status->label() }}
                                        @endif
                                        by {{ $change->actor?->is($change->appointment->patient) ? 'patient' : ($change->actor?->name ?? 'the system') }},
                                        {{ $change->created_at->diffForHumans() }}
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>

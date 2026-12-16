@use('App\Enums\AppointmentStatus')
<x-layouts.app title="Overview">
    <div class="dash-hero mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <p class="dash-hero-eyebrow mb-1">{{ now()->format('l j F Y') }}</p>
                <h1 class="mb-1">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ Str::before(auth()->user()->name, ' ') }}</h1>
                <p class="mb-0">
                    {{ $filters['from']->format('j M') }} – {{ $filters['to']->format('j M Y') }}
                    @if ($upcomingPending > 0)
                        &middot; <a href="{{ route('staff.appointments.index', ['status' => 'pending']) }}">{{ $upcomingPending }} {{ Str::plural('request', $upcomingPending) }} awaiting review</a>
                    @endif
                </p>
            </div>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="dash-period" aria-label="Reporting period">
                @foreach ($periods as $value => $label)
                    <button type="submit" name="period" value="{{ $value }}" @class(['active' => $days === $value]) @if ($days === $value) aria-pressed="true" @endif>{{ $label }}</button>
                @endforeach
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ($kpis as $kpi)
            <div class="col-sm-6 col-xl-3">
                <x-kpi :label="$kpi['label']" :value="$kpi['value']" :icon="$kpi['icon']" :tone="$kpi['tone']" :change="$kpi['change']" :unit="$kpi['unit'] ?? '%'" :good="$kpi['good']" :spark="$kpi['spark']" :period="'vs previous period'" compare />
            </div>
        @endforeach
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <div>Appointments by outcome</div>
                        <div class="card-subtitle">Each day's appointments, by what happened to them</div>
                    </div>
                    <a href="{{ route('staff.reports.index', ['from' => $filters['from']->toDateString(), 'to' => $filters['to']->toDateString()]) }}" class="small">Full report</a>
                </div>
                <div class="card-body">
                    @if ($total === 0)
                        <x-empty-state icon="bar-chart" title="No appointments in this period" />
                    @else
                        <div class="chart-box chart-box-lg">
                            <canvas data-chart="{{ json_encode($outcomeChart) }}" role="img" aria-label="Stacked bar chart of appointments per day by outcome."></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <div>Status breakdown</div>
                        <div class="card-subtitle">All appointments in the period</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="donut-wrap">
                        <div class="chart-box chart-box-donut">
                            <canvas data-chart="{{ json_encode($statusChart) }}" role="img" aria-label="Doughnut chart of appointments by status. Totals are listed below."></canvas>
                        </div>
                        <div class="donut-center" aria-hidden="true">
                            <span class="donut-value">{{ number_format($total) }}</span>
                            <span class="donut-label">appointments</span>
                        </div>
                    </div>
                    <ul class="legend-list mt-3">
                        @foreach (AppointmentStatus::cases() as $status)
                            <li>
                                <span class="legend-dot legend-{{ $status->value }}" aria-hidden="true"></span>
                                <span class="flex-grow-1">{{ $status->label() }}</span>
                                <span class="font-tabular fw-semibold">{{ $statusCounts[$status->value] }}</span>
                                <span class="legend-share font-tabular">{{ $total ? round($statusCounts[$status->value] / $total * 100) : 0 }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <div>Service performance</div>
                        <div class="card-subtitle">Outcomes per service in the period</div>
                    </div>
                    <a href="{{ route('admin.services.index') }}" class="small">Manage services</a>
                </div>
                <div class="card-body">
                    @if (! $hasServiceData)
                        <x-empty-state icon="clipboard2-pulse" title="No appointments in this period" />
                    @else
                        <div class="chart-box" data-chart-height="{{ max(160, $byService->count() * 56 + 60) }}">
                            <canvas data-chart="{{ json_encode($serviceChart) }}" role="img" aria-label="Horizontal stacked bar chart of outcomes per service. Figures are in the table below."></canvas>
                        </div>
                    @endif
                </div>
                @if ($hasServiceData)
                    <div class="table-responsive border-top">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" class="ps-4">Service</th>
                                    <th scope="col" class="text-end">Total</th>
                                    <th scope="col" class="text-end">Attended</th>
                                    <th scope="col" class="text-end pe-4">No-show rate</th>
                                </tr>
                            </thead>
                            <tbody class="font-tabular">
                                @foreach ($byService as $row)
                                    <tr>
                                        <td class="ps-4">{{ $row->service->name }} @unless ($row->service->is_active)<span class="badge text-bg-light border">Inactive</span>@endunless</td>
                                        <td class="text-end">{{ $row->total }}</td>
                                        <td class="text-end">{{ $row->completed }}</td>
                                        <td class="text-end pe-4">{{ $row->no_show_rate === null ? '—' : $row->no_show_rate.'%' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <div>Busiest times of day</div>
                        <div class="card-subtitle">
                            @if ($busiestHour !== null)
                                Peak: {{ sprintf('%02d:00', $busiestHour) }}–{{ sprintf('%02d:00', $busiestHour + 1) }}
                            @else
                                Appointments by starting hour
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if ($hourChart)
                        <div class="chart-box chart-box-md">
                            <canvas data-chart="{{ json_encode($hourChart) }}" role="img" aria-label="Bar chart of appointments by starting hour."></canvas>
                        </div>
                    @else
                        <x-empty-state icon="clock" title="No appointments in this period" />
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">
                    <div>
                        <div>Next 7 days</div>
                        <div class="card-subtitle">{{ $upcomingTotal }} booked {{ Str::plural('appointment', $upcomingTotal) }}</div>
                    </div>
                    <a href="{{ route('staff.schedule', ['view' => 'week']) }}" class="small">Open schedule</a>
                </div>
                <div class="card-body">
                    @if ($upcomingTotal === 0)
                        <x-empty-state icon="calendar-week" title="Nothing booked for the next 7 days" />
                    @else
                        <div class="chart-box chart-box-xl">
                            <canvas data-chart="{{ json_encode($upcomingChart) }}" role="img" aria-label="Stacked bar chart of confirmed and pending appointments for each of the next 7 days."></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header">
                    <span>Recent activity</span>
                    <a href="{{ route('admin.audit.index') }}" class="small">Audit log</a>
                </div>
                @if ($activity->isEmpty())
                    <x-empty-state icon="activity" title="No activity yet" />
                @else
                    <ul class="activity-list">
                        @foreach ($activity as $change)
                            @php
                                $appointment = $change->appointment;
                                $who = $change->changed_by === null ? 'System' : ($change->actor?->is($appointment->patient) ? $appointment->patient->name : ($change->actor?->name ?? 'Someone'));
                                $what = match (true) {
                                    $change->from_status === null => 'booked',
                                    $change->isReschedule() => 'rescheduled',
                                    default => match ($change->to_status) {
                                        AppointmentStatus::Confirmed => 'confirmed',
                                        AppointmentStatus::Declined => 'declined',
                                        AppointmentStatus::Cancelled => 'cancelled',
                                        AppointmentStatus::Completed => 'marked as attended',
                                        AppointmentStatus::NoShow => 'marked as a no-show',
                                        default => 'updated',
                                    },
                                };
                            @endphp
                            <li>
                                <span class="activity-dot legend-{{ $change->to_status->value }}" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <div class="text-truncate">
                                        <span class="fw-semibold">{{ $who }}</span> {{ $what }}
                                        <a href="{{ route('staff.appointments.show', $appointment) }}" class="font-tabular">{{ $appointment->reference }}</a>
                                    </div>
                                    <div class="small text-muted text-truncate">{{ $appointment->service->name }} &middot; {{ $change->created_at->diffForHumans() }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>

@use('App\Enums\AppointmentStatus')
<x-layouts.app title="Overview">
    <x-page-header title="Overview" :subtitle="$filters['from']->format('j M Y').' – '.$filters['to']->format('j M Y')">
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="d-flex gap-2 align-items-center">
                <label for="period" class="visually-hidden">Period</label>
                <select name="period" id="period" class="form-select" data-autosubmit>
                    @foreach ($periods as $value => $label)
                        <option value="{{ $value }}" @selected($days === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-outline-secondary">Apply</button></noscript>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card stat h-100"><div class="card-body">
                <div class="stat-label">Patient accounts</div>
                <div class="stat-value">{{ number_format($patientCount) }}</div>
                <div class="small text-muted">{{ $newPatients }} new in period</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat h-100"><div class="card-body">
                <div class="stat-label">Appointments in period</div>
                <div class="stat-value">{{ number_format($total) }}</div>
                <div class="small text-muted">by scheduled date</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat h-100"><div class="card-body">
                <div class="stat-label">No-show rate</div>
                <div class="stat-value">{{ $noShowRate === null ? '—' : $noShowRate.'%' }}</div>
                <div class="small text-muted">of attended + missed</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat h-100"><div class="card-body">
                <div class="stat-label">Upcoming</div>
                <div class="stat-value">{{ $upcomingConfirmed + $upcomingPending }}</div>
                <div class="small text-muted"><a href="{{ route('staff.appointments.index', ['status' => 'pending']) }}">{{ $upcomingPending }} awaiting review</a></div>
            </div></div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header">Appointments per day</div>
                <div class="card-body">
                    @if ($total === 0)
                        <x-empty-state icon="bar-chart" title="No appointments in this period" />
                    @else
                        <div class="chart-box">
                            <canvas data-chart="{{ json_encode($trendChart) }}" role="img" aria-label="Bar chart of appointments per day. Totals by status are listed alongside."></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header">By status</div>
                <ul class="list-group list-group-flush">
                    @foreach (AppointmentStatus::cases() as $status)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <x-status-badge :status="$status" />
                            <span class="font-tabular fw-semibold">{{ $statusCounts[$status->value] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <span>Service usage</span>
                    <a href="{{ route('staff.reports.index', ['from' => $filters['from']->toDateString(), 'to' => $filters['to']->toDateString()]) }}" class="small fw-normal">Full report</a>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Service</th>
                                <th scope="col" class="text-end">Appointments</th>
                                <th scope="col" class="text-end">Attended</th>
                                <th scope="col" class="text-end">No-show rate</th>
                            </tr>
                        </thead>
                        <tbody class="font-tabular">
                            @forelse ($byService as $row)
                                <tr>
                                    <td>{{ $row->service->name }} @unless ($row->service->is_active)<span class="badge text-bg-light border">Inactive</span>@endunless</td>
                                    <td class="text-end">{{ $row->total }}</td>
                                    <td class="text-end">{{ $row->completed }}</td>
                                    <td class="text-end">{{ $row->no_show_rate === null ? '—' : $row->no_show_rate.'%' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted">No services configured.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header">Configuration</div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between"><a href="{{ route('admin.services.index') }}">Active services</a><span class="font-tabular">{{ $activeServices }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><a href="{{ route('admin.staff.index') }}">Active staff accounts</a><span class="font-tabular">{{ $staffCount }}</span></li>
                    <li class="list-group-item"><a href="{{ route('admin.closures.index') }}">Closures and holidays</a></li>
                    <li class="list-group-item"><a href="{{ route('admin.settings.edit') }}">Booking rules</a></li>
                </ul>
            </div>
        </div>
    </div>
</x-layouts.app>

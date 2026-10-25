@use('App\Enums\AppointmentStatus')
@php
    $query = array_filter([
        'from' => $filters['from']->toDateString(),
        'to' => $filters['to']->toDateString(),
        'status' => $filters['status'],
        'service_id' => $filters['service_id'],
    ]);
@endphp
<x-layouts.app title="Reports">
    <x-page-header title="Appointment report" :subtitle="$filters['from']->format('j M Y').' – '.$filters['to']->format('j M Y')">
        @if ($canExport)
            <x-slot:actions>
                <a href="{{ route('staff.reports.export', $query) }}" class="btn btn-outline-primary"><i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <form method="GET" action="{{ route('staff.reports.index') }}" class="card mb-4">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-3">
                    <label for="from" class="form-label small">From</label>
                    <input type="date" name="from" id="from" value="{{ $filters['from']->toDateString() }}" class="form-control">
                </div>
                <div class="col-6 col-md-3">
                    <label for="to" class="form-label small">To</label>
                    <input type="date" name="to" id="to" value="{{ $filters['to']->toDateString() }}" @class(['form-control', 'is-invalid' => $errors->has('to')])>
                </div>
                <div class="col-6 col-md-2">
                    <label for="status" class="form-label small">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Any</option>
                        @foreach (AppointmentStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="service_id" class="form-label small">Service</label>
                    <select name="service_id" id="service_id" class="form-select">
                        <option value="">Any</option>
                        @foreach ($services as $id => $name)
                            <option value="{{ $id }}" @selected($filters['service_id'] == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Apply</button>
                </div>
            </div>
            @if ($errors->any())
                <div class="text-danger small mt-2">{{ $errors->first() }}</div>
            @endif
            <p class="small text-muted mb-0 mt-2">Appointments are counted by their scheduled date. Ranges are limited to one year.</p>
        </div>
    </form>

    <div class="row g-3 mb-4">
        @foreach (AppointmentStatus::cases() as $status)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card stat"><div class="card-body">
                    <div class="stat-label">{{ $status->label() }}</div>
                    <div class="stat-value">{{ $statusCounts[$status->value] }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card mb-4">
        <div class="card-header">By service</div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Service</th>
                        <th scope="col" class="text-end">Total</th>
                        <th scope="col" class="text-end">Attended</th>
                        <th scope="col" class="text-end">No-show</th>
                        <th scope="col" class="text-end">Cancelled / declined</th>
                        <th scope="col" class="text-end">Still open</th>
                        <th scope="col" class="text-end">No-show rate</th>
                    </tr>
                </thead>
                <tbody class="font-tabular">
                    @foreach ($byService as $row)
                        <tr>
                            <td>{{ $row->service->name }}</td>
                            <td class="text-end">{{ $row->total }}</td>
                            <td class="text-end">{{ $row->completed }}</td>
                            <td class="text-end">{{ $row->no_show }}</td>
                            <td class="text-end">{{ $row->not_held }}</td>
                            <td class="text-end">{{ $row->open }}</td>
                            <td class="text-end">{{ $row->no_show_rate === null ? '—' : $row->no_show_rate.'%' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer small text-muted">No-show rate = no-shows ÷ (attended + no-shows).</div>
    </div>

    <div class="card">
        <div class="card-header">Appointments ({{ $appointments->total() }})</div>
        @if ($appointments->isEmpty())
            <x-empty-state icon="clipboard-data" title="No appointments in this period" />
        @else
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th scope="col">Reference</th><th scope="col">Date and time</th><th scope="col">Service</th><th scope="col">Patient</th><th scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($appointments as $appointment)
                            <tr>
                                <td class="font-tabular"><a href="{{ route('staff.appointments.show', $appointment) }}">{{ $appointment->reference }}</a></td>
                                <td class="font-tabular">{{ $appointment->starts_at->format('D j M Y, H:i') }}</td>
                                <td>{{ $appointment->service->name }}</td>
                                <td>{{ $appointment->patient->name }}</td>
                                <td><x-status-badge :status="$appointment->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $appointments->links() }}</div>
</x-layouts.app>

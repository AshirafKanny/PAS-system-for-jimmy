@use('App\Enums\AppointmentStatus')
<x-layouts.app title="Appointments">
    <x-page-header title="Appointments" subtitle="Search by reference, patient name, email or phone number." />

    <form method="GET" action="{{ route('staff.appointments.index') }}" class="card mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="q" class="form-label small">Search</label>
                    <input type="search" name="q" id="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="APT-… or patient">
                </div>
                <div class="col-6 col-md-2">
                    <label for="status" class="form-label small">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Any</option>
                        @foreach (AppointmentStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="service_id" class="form-label small">Service</label>
                    <select name="service_id" id="service_id" class="form-select">
                        <option value="">Any</option>
                        @foreach ($services as $id => $name)
                            <option value="{{ $id }}" @selected(($filters['service_id'] ?? null) == $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="from" class="form-label small">From</label>
                    <input type="date" name="from" id="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-6 col-md-2">
                    <label for="to" class="form-label small">To</label>
                    <input type="date" name="to" id="to" value="{{ $filters['to'] ?? '' }}" @class(['form-control', 'is-invalid' => $errors->has('to')])>
                </div>
            </div>
            @if ($errors->any())
                <div class="text-danger small mt-2">{{ $errors->first() }}</div>
            @endif
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Search</button>
                @if (array_filter($filters))
                    <a href="{{ route('staff.appointments.index') }}" class="btn btn-link">Clear filters</a>
                @endif
            </div>
        </div>
    </form>

    <div class="card">
        @if ($appointments->isEmpty())
            <x-empty-state icon="search" title="No appointments match these filters" />
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Date and time</th>
                            <th scope="col">Patient</th>
                            <th scope="col">Service</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($appointments as $appointment)
                            <tr>
                                <td class="font-tabular"><a href="{{ route('staff.appointments.show', $appointment) }}">{{ $appointment->reference }}</a></td>
                                <td class="font-tabular">{{ $appointment->starts_at->format('D j M Y, H:i') }}</td>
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

    <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small text-muted">{{ $appointments->total() }} {{ Str::plural('result', $appointments->total()) }}</span>
        {{ $appointments->links() }}
    </div>
</x-layouts.app>

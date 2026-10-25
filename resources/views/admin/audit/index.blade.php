<x-layouts.app title="Audit log">
    <x-page-header title="Audit log" subtitle="Read-only record of sign-ins, appointment changes and administrative actions." />

    <form method="GET" action="{{ route('admin.audit.index') }}" class="card mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="category" class="form-label small">Type</label>
                    <select name="category" id="category" class="form-select">
                        <option value="">All</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="actor" class="form-label small">Done by</label>
                    <input type="search" name="actor" id="actor" value="{{ $filters['actor'] ?? '' }}" class="form-control" placeholder="Name or email">
                </div>
                <div class="col-6 col-md-2">
                    <label for="from" class="form-label small">From</label>
                    <input type="date" name="from" id="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-6 col-md-2">
                    <label for="to" class="form-label small">To</label>
                    <input type="date" name="to" id="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
                </div>
                <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Filter</button></div>
            </div>
            @if ($errors->any())<div class="text-danger small mt-2">{{ $errors->first() }}</div>@endif
        </div>
    </form>

    <div class="card">
        @if ($logs->isEmpty())
            <x-empty-state icon="journal-text" title="No entries match these filters" />
        @else
            <div class="table-responsive">
                <table class="table table-sm mb-0 small">
                    <thead>
                        <tr>
                            <th scope="col">When</th>
                            <th scope="col">Event</th>
                            <th scope="col">Done by</th>
                            <th scope="col">Record</th>
                            <th scope="col">Details</th>
                            <th scope="col">IP address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="text-nowrap font-tabular">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                <td><code>{{ $log->event }}</code></td>
                                <td>{{ $log->user?->name ?? '—' }}</td>
                                <td class="text-nowrap">{{ $log->subject_type ? class_basename($log->subject_type).' #'.$log->subject_id : '—' }}</td>
                                <td class="text-break">
                                    @if ($log->properties)
                                        <code class="text-body">{{ json_encode($log->properties, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code>
                                    @endif
                                </td>
                                <td class="font-tabular">{{ $log->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
</x-layouts.app>

<x-layouts.app title="Patient accounts">
    <x-page-header title="Patient accounts" subtitle="Patients register themselves. Deactivating an account stops sign-in and keeps its appointment history." />

    <form method="GET" action="{{ route('admin.patients.index') }}" class="d-flex gap-2 mb-3" role="search">
        <label for="q" class="visually-hidden">Search patients</label>
        <input type="search" name="q" id="q" value="{{ $term }}" class="form-control" placeholder="Name, email or phone">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <div class="card">
        @if ($patients->isEmpty())
            <x-empty-state icon="people" title="No patient accounts found" />
        @else
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Phone</th>
                            <th scope="col">Registered</th>
                            <th scope="col">Appointments</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($patients as $patient)
                            <tr @class(['text-muted' => ! $patient->is_active])>
                                <td>{{ $patient->name }}</td>
                                <td>{{ $patient->email }} @unless ($patient->hasVerifiedEmail())<span class="badge text-bg-light border">Unverified</span>@endunless</td>
                                <td class="font-tabular">{{ $patient->phone }}</td>
                                <td>{{ $patient->created_at->format('j M Y') }}</td>
                                <td class="font-tabular">
                                    <a href="{{ route('staff.appointments.index', ['q' => $patient->email]) }}">{{ $patient->appointments_count }}</a>
                                </td>
                                <td>{!! $patient->is_active ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Deactivated</span>' !!}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.patients.status', $patient) }}"
                                        @if ($patient->is_active) data-confirm="Deactivate {{ $patient->name }}'s account? They will not be able to sign in." data-confirm-button="Deactivate" @endif>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $patient->is_active ? 0 : 1 }}">
                                        <button type="submit" @class(['btn btn-sm', 'btn-outline-danger' => $patient->is_active, 'btn-outline-success' => ! $patient->is_active])>
                                            {{ $patient->is_active ? 'Deactivate' : 'Reactivate' }}<span class="visually-hidden"> {{ $patient->name }}</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $patients->links() }}</div>
</x-layouts.app>

<x-layouts.app title="My appointments">
    <x-page-header title="My appointments">
        <x-slot:actions>
            <a href="{{ route('patient.book') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Book an appointment</a>
        </x-slot:actions>
    </x-page-header>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a @class(['nav-link', 'active' => $tab === 'upcoming']) href="{{ route('patient.appointments.index') }}" @if ($tab === 'upcoming') aria-current="page" @endif>Upcoming</a>
        </li>
        <li class="nav-item">
            <a @class(['nav-link', 'active' => $tab === 'past']) href="{{ route('patient.appointments.index', ['tab' => 'past']) }}" @if ($tab === 'past') aria-current="page" @endif>Past and cancelled</a>
        </li>
    </ul>

    <div class="card">
        @if ($appointments->isEmpty())
            <x-empty-state icon="calendar" :title="$tab === 'upcoming' ? 'You have no upcoming appointments' : 'No past appointments'">
                @if ($tab === 'upcoming')
                    <a href="{{ route('patient.book') }}">Book an appointment</a>
                @endif
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Date and time</th>
                            <th scope="col">Service</th>
                            <th scope="col">Reference</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($appointments as $appointment)
                            <tr>
                                <td class="font-tabular">{{ $appointment->starts_at->format('D j M Y, H:i') }}</td>
                                <td>{{ $appointment->service->name }}</td>
                                <td class="font-tabular">{{ $appointment->reference }}</td>
                                <td><x-status-badge :status="$appointment->status" /></td>
                                <td class="text-end"><a href="{{ route('patient.appointments.show', $appointment) }}">View<span class="visually-hidden"> {{ $appointment->reference }}</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($tab === 'past')
        <div class="mt-3">{{ $appointments->links() }}</div>
    @endif
</x-layouts.app>

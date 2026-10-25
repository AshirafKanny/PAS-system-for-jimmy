@use('App\Models\AvailabilityWindow')
<x-layouts.app :title="'Opening hours: '.$service->name">
    <x-page-header :title="'Opening hours: '.$service->name" :subtitle="$service->duration_minutes.'-minute slots, '.$service->capacity.' '.Str::plural('patient', $service->capacity).' per slot'" :back="route('admin.services.index')" back-label="Services" />

    @if ($affected->isNotEmpty())
        <div class="alert alert-warning" role="alert">
            <p class="fw-semibold mb-2">{{ $affected->count() }} upcoming {{ Str::plural('appointment', $affected->count()) }} fall within those hours:</p>
            <ul class="mb-2 small">
                @foreach ($affected->take(10) as $appointment)
                    <li><a href="{{ route('staff.appointments.show', $appointment) }}">{{ $appointment->reference }}</a> &middot; {{ $appointment->starts_at->format('D j M, H:i') }} &middot; {{ $appointment->patient->name }}</li>
                @endforeach
            </ul>
            <p class="small mb-0">Removing the hours will not cancel them. Use the button again with confirmation below to proceed, then contact or reschedule these patients.</p>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Weekly hours</div>
                <ul class="list-group list-group-flush">
                    @foreach (AvailabilityWindow::DAY_NAMES as $day => $dayName)
                        <li class="list-group-item">
                            <div class="row align-items-center">
                                <div class="col-sm-3 fw-semibold">{{ $dayName }}</div>
                                <div class="col-sm-9">
                                    @forelse ($windowsByDay->get($day, []) as $window)
                                        <div class="d-flex align-items-center gap-2 py-1">
                                            <span class="font-tabular">{{ substr($window->start_time, 0, 5) }} – {{ substr($window->end_time, 0, 5) }}</span>
                                            <form method="POST" action="{{ route('admin.services.hours.destroy', [$service, $window]) }}" data-confirm="Remove {{ $dayName }} {{ substr($window->start_time, 0, 5) }}–{{ substr($window->end_time, 0, 5) }}? No new bookings will be possible in these hours." data-confirm-button="Remove hours">
                                                @csrf
                                                @method('DELETE')
                                                @if (session('affected_window') === $window->id)
                                                    <input type="hidden" name="confirm_affected" value="1">
                                                @endif
                                                <button type="submit" class="btn btn-sm btn-link text-danger p-0">
                                                    {{ session('affected_window') === $window->id ? 'Remove anyway' : 'Remove' }}<span class="visually-hidden"> {{ $dayName }} {{ substr($window->start_time, 0, 5) }}</span>
                                                </button>
                                            </form>
                                        </div>
                                    @empty
                                        <span class="text-muted">Closed</span>
                                    @endforelse
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Add opening hours</div>
                <div class="card-body">
                    <p class="small text-muted">Add two periods on the same day to leave a break, for example 08:00–12:30 and 14:00–17:00.</p>
                    <form method="POST" action="{{ route('admin.services.hours.store', $service) }}" novalidate>
                        @csrf
                        <x-select name="day_of_week" label="Day" :options="AvailabilityWindow::DAY_NAMES" :value="1" required />
                        <div class="row">
                            <div class="col-6"><x-input name="start_time" type="time" label="Opens" value="08:00" required /></div>
                            <div class="col-6"><x-input name="end_time" type="time" label="Closes" value="17:00" required /></div>
                        </div>
                        <button type="submit" class="btn btn-primary">Add hours</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>

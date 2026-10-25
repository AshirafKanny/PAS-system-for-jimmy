@use('App\Models\AvailabilityWindow')
<x-layouts.public title="Services">
    <div class="container">
        <x-page-header title="Services" subtitle="Appointment types that can currently be booked online, with their opening hours." />

        @forelse ($services as $service)
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <h2 class="h5">{{ $service->name }}</h2>
                            <p class="text-muted mb-2">{{ $service->description }}</p>
                            <p class="small mb-0">
                                <i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $service->duration_minutes }}-minute appointments
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h3 class="h6 text-muted">Opening hours</h3>
                            <table class="table table-sm mb-0">
                                <tbody>
                                    @foreach ($service->availabilityWindows->groupBy('day_of_week') as $day => $windows)
                                        <tr>
                                            <th scope="row" class="fw-normal">{{ AvailabilityWindow::DAY_NAMES[$day] }}</th>
                                            <td class="font-tabular">
                                                {{ $windows->map(fn ($w) => substr($w->start_time, 0, 5).'–'.substr($w->end_time, 0, 5))->join(', ') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="card"><x-empty-state icon="calendar-x" title="No services are open for booking at the moment." /></div>
        @endforelse

        <p class="small text-muted">Public holidays and other closures are excluded automatically when you choose a date.</p>
    </div>
</x-layouts.public>

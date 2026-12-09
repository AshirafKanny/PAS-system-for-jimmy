@use('App\Models\AvailabilityWindow')
<x-layouts.public title="Services">
    <x-page-intro title="Services and opening hours" subtitle="Appointment types you can book online. Public holidays and other closures are excluded automatically when you choose a date." />

    <div class="container pb-5">
        @forelse ($services as $service)
            @php($next = $nextSlots[$service->id] ?? null)
            <div class="card mb-3">
                <div class="card-body p-4">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="d-flex gap-3">
                                <span class="stat"><span class="stat-icon" aria-hidden="true"><i class="bi bi-clipboard2-pulse"></i></span></span>
                                <div>
                                    <h2 class="h5 mb-1">{{ $service->name }}</h2>
                                    <p class="text-muted mb-3">{{ $service->description }}</p>
                                    <div class="d-flex flex-wrap gap-3 small">
                                        <span><i class="bi bi-clock me-1 text-muted" aria-hidden="true"></i>{{ $service->duration_minutes }}-minute appointments</span>
                                        @if ($next)
                                            <span class="text-success fw-semibold"><i class="bi bi-calendar-check me-1" aria-hidden="true"></i>Next free: {{ $next->start->format('D j M, H:i') }}</span>
                                        @else
                                            <span class="text-muted"><i class="bi bi-calendar-x me-1" aria-hidden="true"></i>No free times in the next 3 weeks</span>
                                        @endif
                                    </div>
                                    @guest
                                        <a href="{{ route('register') }}" class="btn btn-primary btn-sm mt-3">Book this service</a>
                                    @else
                                        @if (auth()->user()->isPatient())
                                            <a href="{{ route('patient.book.slots', $service) }}" class="btn btn-primary btn-sm mt-3">Book this service</a>
                                        @endif
                                    @endguest
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <h3 class="form-section-title mt-0">Opening hours</h3>
                            <table class="table table-sm mb-0">
                                <tbody>
                                    @foreach ($service->availabilityWindows->sortBy(fn ($w) => [($w->day_of_week + 6) % 7, $w->start_time])->groupBy('day_of_week') as $day => $windows)
                                        <tr>
                                            <th scope="row" class="fw-medium w-50">{{ AvailabilityWindow::DAY_NAMES[$day] }}</th>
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
    </div>
</x-layouts.public>

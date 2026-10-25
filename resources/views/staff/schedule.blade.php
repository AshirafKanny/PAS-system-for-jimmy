@php
    $link = fn (array $params) => route('staff.schedule', array_filter($params + ['view' => $view, 'date' => $date->toDateString(), 'service_id' => $serviceId], fn ($v) => $v !== null));
    $heading = match ($view) {
        'day' => $date->format('l j F Y'),
        'week' => $from->format('j M').' – '.$to->format('j M Y'),
        'month' => $date->format('F Y'),
    };
@endphp
<x-layouts.app title="Schedule">
    <x-page-header title="Schedule" :subtitle="$heading" />

    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
        <div class="btn-group" role="group" aria-label="Change period">
            <a href="{{ $link(['date' => $previous->toDateString()]) }}" class="btn btn-outline-secondary"><i class="bi bi-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Previous</span></a>
            <a href="{{ $link(['date' => today()->toDateString()]) }}" class="btn btn-outline-secondary">Today</a>
            <a href="{{ $link(['date' => $next->toDateString()]) }}" class="btn btn-outline-secondary"><i class="bi bi-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Next</span></a>
        </div>

        <div class="btn-group" role="group" aria-label="View">
            @foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $key => $label)
                <a href="{{ $link(['view' => $key]) }}" @class(['btn', 'btn-primary' => $view === $key, 'btn-outline-primary' => $view !== $key]) @if ($view === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('staff.schedule') }}" class="d-flex gap-2 align-items-center">
            <input type="hidden" name="view" value="{{ $view }}">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <label for="service_id" class="visually-hidden">Service</label>
            <select name="service_id" id="service_id" class="form-select" data-autosubmit>
                <option value="">All services</option>
                @foreach ($services as $id => $name)
                    <option value="{{ $id }}" @selected($serviceId == $id)>{{ $name }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-outline-secondary">Apply</button></noscript>
        </form>
    </div>

    @if ($view === 'day')
        <div class="card">
            @if ($appointments->isEmpty())
                <x-empty-state icon="calendar" title="No appointments on this day" />
            @else
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th scope="col">Time</th><th scope="col">Patient</th><th scope="col">Phone</th><th scope="col">Service</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                            @foreach ($appointments as $appointment)
                                <tr>
                                    <td class="font-tabular"><a href="{{ route('staff.appointments.show', $appointment) }}">{{ $appointment->starts_at->format('H:i') }}–{{ $appointment->ends_at->format('H:i') }}</a></td>
                                    <td>{{ $appointment->patient->name }}</td>
                                    <td class="font-tabular">{{ $appointment->patient->phone }}</td>
                                    <td>{{ $appointment->service->name }}</td>
                                    <td><x-status-badge :status="$appointment->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @elseif ($view === 'week')
        <div class="schedule-week">
            @for ($day = $from; $day->lte($to); $day = $day->addDay())
                <div @class(['schedule-day', 'is-today' => $day->isToday()])>
                    <div class="schedule-day-head">
                        <a href="{{ $link(['view' => 'day', 'date' => $day->toDateString()]) }}">{{ $day->format('D j M') }}</a>
                    </div>
                    @foreach ($byDay->get($day->toDateString(), []) as $appointment)
                        <a href="{{ route('staff.appointments.show', $appointment) }}" @class(['schedule-item', 'is-pending' => $appointment->status === \App\Enums\AppointmentStatus::Pending])>
                            <span class="font-tabular fw-semibold">{{ $appointment->starts_at->format('H:i') }}</span>
                            {{ $appointment->patient->name }}
                            <span class="d-block text-muted">{{ $appointment->service->name }} &middot; {{ $appointment->status->label() }}</span>
                        </a>
                    @endforeach
                </div>
            @endfor
        </div>
    @else
        @php
            $cursor = $from->startOfWeek();
            $end = $to->endOfWeek();
        @endphp
        <div class="card">
            <div class="table-responsive">
                <table class="table table-bordered mb-0 month-grid">
                    <thead>
                        <tr>@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<th scope="col">{{ $d }}</th>@endforeach</tr>
                    </thead>
                    <tbody>
                        @while ($cursor->lte($end))
                            <tr>
                                @for ($i = 0; $i < 7; $i++, $cursor = $cursor->addDay())
                                    @php($dayItems = $byDay->get($cursor->toDateString(), collect()))
                                    <td @class(['is-other-month' => $cursor->month !== $date->month, 'table-active' => $cursor->isToday()])>
                                        <span class="date-number">{{ $cursor->day }}</span>
                                        @if ($dayItems->isNotEmpty())
                                            <a class="count-link" href="{{ $link(['view' => 'day', 'date' => $cursor->toDateString()]) }}">
                                                {{ $dayItems->count() }} {{ Str::plural('appointment', $dayItems->count()) }}
                                            </a>
                                            @php($pendingOnDay = $dayItems->where('status', \App\Enums\AppointmentStatus::Pending)->count())
                                            @if ($pendingOnDay)
                                                <span class="small text-warning-emphasis">{{ $pendingOnDay }} pending</span>
                                            @endif
                                        @endif
                                    </td>
                                @endfor
                            </tr>
                        @endwhile
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <p class="small text-muted mt-3">Cancelled and declined appointments are not shown on the schedule.</p>
</x-layouts.app>

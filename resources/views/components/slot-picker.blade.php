@props([
    'picker',
    'baseUrl',
    'slotUrl' => null,  // closure(Slot): string — slots become links; otherwise radio inputs named starts_at
    'current' => null,  // start time of the appointment being moved, shown as unavailable
])
@php
    $query = fn (array $params) => $baseUrl.'?'.http_build_query($params);
    $selectedSlots = $picker->selectedSlots();
@endphp

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                @if ($picker->previousMonth)
                    <a href="{{ $query(['month' => $picker->previousMonth->format('Y-m')]) }}" class="btn btn-sm btn-outline-secondary" aria-label="Previous month"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                @else
                    <span class="btn btn-sm btn-outline-secondary disabled" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>
                @endif
                <h2 class="h6 mb-0" id="calendar-heading">{{ $picker->month->format('F Y') }}</h2>
                @if ($picker->nextMonth)
                    <a href="{{ $query(['month' => $picker->nextMonth->format('Y-m')]) }}" class="btn btn-sm btn-outline-secondary" aria-label="Next month"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                @else
                    <span class="btn btn-sm btn-outline-secondary disabled" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
                @endif
            </div>
            <div class="card-body p-2">
                <table class="table table-borderless calendar" aria-labelledby="calendar-heading">
                    <thead>
                        <tr>
                            @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayName)
                                <th scope="col">{{ $dayName }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($picker->weeks() as $week)
                            <tr>
                                @foreach ($week as $day)
                                    <td>
                                        @if ($day)
                                            @php($key = $day->toDateString())
                                            @if ($picker->hasAvailability($key))
                                                <a href="{{ $query(['month' => $picker->month->format('Y-m'), 'date' => $key]) }}"
                                                   @class(['day', 'selected' => $picker->selected === $key])
                                                   @if ($picker->selected === $key) aria-current="date" @endif
                                                   aria-label="{{ $day->format('l j F') }}, times available">{{ $day->day }}</a>
                                            @elseif ($picker->days->has($key))
                                                <span class="day full" title="Fully booked"><span aria-hidden="true">{{ $day->day }}</span><span class="visually-hidden">{{ $day->format('j F') }}, fully booked</span></span>
                                            @else
                                                <span class="day"><span aria-hidden="true">{{ $day->day }}</span><span class="visually-hidden">{{ $day->format('j F') }}, not available</span></span>
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <p class="small text-muted mt-2 mb-0">Highlighted dates have free times. Dates beyond the booking window, closures and days without opening hours cannot be selected.</p>
    </div>

    <div class="col-lg-7">
        @if (! $picker->selected)
            <div class="card">
                <x-empty-state icon="calendar-x" title="No free times this month">
                    @if ($picker->nextMonth)
                        <a href="{{ $query(['month' => $picker->nextMonth->format('Y-m')]) }}">Check {{ $picker->nextMonth->format('F') }}</a>
                    @else
                        There are no free times within the current booking window.
                    @endif
                </x-empty-state>
            </div>
        @else
            <fieldset>
                <legend class="h6">Available times on {{ \Carbon\CarbonImmutable::parse($picker->selected)->format('l j F Y') }}</legend>
                <div class="slot-grid">
                    @foreach ($selectedSlots as $slot)
                        @php($isCurrent = $current && $slot->start->equalTo($current))
                        @if (! $slot->isAvailable() || $isCurrent)
                            <span class="slot is-full">
                                {{ $slot->start->format('H:i') }}
                                <small>{{ $isCurrent ? 'Current time' : 'Full' }}</small>
                            </span>
                        @elseif ($slotUrl)
                            <a href="{{ $slotUrl($slot) }}" class="slot">
                                {{ $slot->start->format('H:i') }}
                                @if ($slot->capacity > 1)<small>{{ $slot->remaining() }} of {{ $slot->capacity }} free</small>@endif
                            </a>
                        @else
                            @php($value = $slot->start->format('Y-m-d\TH:i'))
                            <div>
                                <input type="radio" class="btn-check" name="starts_at" id="slot-{{ $slot->start->format('Hi') }}" value="{{ $value }}" @checked(old('starts_at') === $value) required>
                                <label class="slot w-100" for="slot-{{ $slot->start->format('Hi') }}">
                                    {{ $slot->start->format('H:i') }}
                                    @if ($slot->capacity > 1)<small>{{ $slot->remaining() }} of {{ $slot->capacity }} free</small>@endif
                                </label>
                            </div>
                        @endif
                    @endforeach
                </div>
                @error('starts_at')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror
            </fieldset>
        @endif
    </div>
</div>

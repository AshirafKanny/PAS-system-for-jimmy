<?php

namespace App\Services;

use App\Exceptions\SchedulingException;
use App\Models\Appointment;
use App\Models\Closure;
use App\Models\Service;
use App\Support\BookingRules;
use App\Support\Slot;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public function __construct(private readonly BookingRules $rules) {}

    /** @return Collection<int, Slot> */
    public function slotsForDate(Service $service, CarbonInterface $date): Collection
    {
        return $this->slotsForRange($service, $date, $date)->get($date->toDateString(), collect());
    }

    /**
     * Bookable slots (including full ones) for each date in the range that falls
     * inside the booking window, keyed by Y-m-d. Dates without slots are omitted.
     *
     * @return Collection<string, Collection<int, Slot>>
     */
    public function slotsForRange(Service $service, CarbonInterface $from, CarbonInterface $to): Collection
    {
        if (! $service->is_active) {
            return collect();
        }

        $earliest = $this->rules->earliestBookableStart();
        $from = CarbonImmutable::parse($from)->startOfDay()->max($earliest->startOfDay());
        $to = CarbonImmutable::parse($to)->startOfDay()->min($this->rules->lastBookableDate());

        if ($from->gt($to)) {
            return collect();
        }

        $windows = $service->availabilityWindows()->get()->groupBy('day_of_week');
        $closures = Closure::affecting($service, $from, $to->endOfDay())->get();
        $booked = $this->bookedCounts($service, $from, $to->endOfDay());

        $result = collect();

        foreach (CarbonPeriod::create($from, $to) as $day) {
            $day = CarbonImmutable::parse($day);
            $slots = collect();

            foreach ($windows->get($day->dayOfWeek, []) as $window) {
                $cursor = $day->setTimeFromTimeString($window->start_time);
                $windowEnd = $day->setTimeFromTimeString($window->end_time);

                while ($cursor->addMinutes($service->duration_minutes)->lte($windowEnd)) {
                    $end = $cursor->addMinutes($service->duration_minutes);

                    if ($cursor->gte($earliest) && ! $this->isClosed($closures, $cursor, $end)) {
                        $slots->push(new Slot(
                            $cursor,
                            $end,
                            $service->capacity,
                            $booked[$cursor->format('Y-m-d H:i:s')] ?? 0,
                        ));
                    }

                    $cursor = $end;
                }
            }

            if ($slots->isNotEmpty()) {
                $result->put($day->toDateString(), $slots->sortBy(fn (Slot $s) => $s->start->getTimestamp())->values());
            }
        }

        return $result;
    }

    /**
     * Re-validate a requested start time against every rule and return its slot.
     * Called inside the booking transaction, after the service row is locked.
     */
    public function assertBookable(Service $service, CarbonInterface $start): Slot
    {
        $start = CarbonImmutable::parse($start);

        if (! $service->is_active) {
            throw new SchedulingException('This service is not currently accepting bookings.');
        }

        if ($start->lt($this->rules->earliestBookableStart())) {
            throw new SchedulingException(sprintf(
                'Appointments must be booked at least %d hour(s) in advance.',
                $this->rules->get('min_notice_hours'),
            ));
        }

        if ($start->startOfDay()->gt($this->rules->lastBookableDate())) {
            throw new SchedulingException(sprintf(
                'Appointments can only be booked up to %d days ahead.',
                $this->rules->get('max_advance_days'),
            ));
        }

        $end = $start->addMinutes($service->duration_minutes);
        if (Closure::affecting($service, $start, $end)->exists()) {
            throw new SchedulingException('The facility is closed at the selected time. Please choose another date.');
        }

        $slot = $this->slotsForDate($service, $start)->first(fn (Slot $s) => $s->start->equalTo($start));

        if ($slot === null) {
            throw new SchedulingException('The selected time is outside the opening hours for this service.');
        }

        if (! $slot->isAvailable()) {
            throw new SchedulingException('That time slot has just been fully booked. Please choose another time.');
        }

        return $slot;
    }

    /** @return array<string, int> active booking counts keyed by start time */
    private function bookedCounts(Service $service, CarbonInterface $from, CarbonInterface $to): array
    {
        return Appointment::query()
            ->where('service_id', $service->id)
            ->active()
            ->whereBetween('starts_at', [$from, $to])
            ->selectRaw('starts_at, COUNT(*) as total')
            ->groupBy('starts_at')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->starts_at->format('Y-m-d H:i:s') => (int) $row->total])
            ->all();
    }

    private function isClosed(Collection $closures, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return $closures->contains(fn (Closure $c) => $c->starts_at->lt($end) && $c->ends_at->gt($start));
    }
}

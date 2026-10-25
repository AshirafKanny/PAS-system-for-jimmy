<?php

namespace App\Support;

use App\Models\Service;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Throwable;

/** Builds the month calendar and slot list shown when choosing an appointment time. */
final class SlotPicker
{
    /**
     * @param  Collection<string, Collection<int, Slot>>  $days
     */
    private function __construct(
        public readonly CarbonImmutable $month,
        public readonly Collection $days,
        public readonly ?string $selected,
        public readonly ?CarbonImmutable $previousMonth,
        public readonly ?CarbonImmutable $nextMonth,
    ) {}

    public static function fromRequest(Request $request, Service $service, AvailabilityService $availability, BookingRules $rules): self
    {
        $firstMonth = $rules->earliestBookableStart()->startOfMonth();
        $lastMonth = $rules->lastBookableDate()->startOfMonth();

        $selected = self::parse($request->query('date'), 'Y-m-d');
        $month = self::parse($request->query('month'), 'Y-m')?->startOfMonth()
            ?? $selected?->startOfMonth()
            ?? $firstMonth;
        $month = $month->max($firstMonth)->min($lastMonth);

        $days = $availability->slotsForRange($service, $month, $month->endOfMonth());

        $selectedKey = $selected?->toDateString();
        if ($selectedKey === null || ! $days->has($selectedKey)) {
            $selectedKey = $days->search(fn (Collection $slots) => $slots->contains(fn (Slot $s) => $s->isAvailable())) ?: null;
        }

        return new self(
            $month,
            $days,
            $selectedKey,
            $month->gt($firstMonth) ? $month->subMonth() : null,
            $month->lt($lastMonth) ? $month->addMonth() : null,
        );
    }

    /** @return Collection<int, Slot> */
    public function selectedSlots(): Collection
    {
        return $this->selected ? $this->days->get($this->selected, collect()) : collect();
    }

    public function hasAvailability(string $date): bool
    {
        return $this->days->get($date, collect())->contains(fn (Slot $s) => $s->isAvailable());
    }

    /** @return list<list<?CarbonImmutable>> weeks of days (Monday first), null for padding */
    public function weeks(): array
    {
        $cells = array_fill(0, $this->month->dayOfWeekIso - 1, null);
        for ($day = $this->month; $day->month === $this->month->month; $day = $day->addDay()) {
            $cells[] = $day;
        }

        return array_chunk(array_pad($cells, (int) ceil(count($cells) / 7) * 7, null), 7);
    }

    private static function parse(mixed $value, string $format): ?CarbonImmutable
    {
        if (! is_string($value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!'.$format, $value);

            return $date && $date->format($format) === $value ? $date : null;
        } catch (Throwable) {
            return null;
        }
    }
}

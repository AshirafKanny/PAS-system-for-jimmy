<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** All figures are computed from appointment records at request time. */
class ReportService
{
    /**
     * @param  array{from: CarbonImmutable, to: CarbonImmutable, status?: ?string, service_id?: ?int}  $filters
     */
    public function query(array $filters): Builder
    {
        return Appointment::query()
            ->whereBetween('starts_at', [$filters['from']->startOfDay(), $filters['to']->endOfDay()])
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['service_id'] ?? null, fn (Builder $q, $id) => $q->where('service_id', $id));
    }

    /** @return array<string, int> count per status value, including zeros */
    public function statusCounts(array $filters): array
    {
        $counts = $this->query($filters)
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(AppointmentStatus::cases())
            ->mapWithKeys(fn (AppointmentStatus $s) => [$s->value => (int) ($counts[$s->value] ?? 0)])
            ->all();
    }

    /** @return Collection<string, int> appointments per day, keyed by Y-m-d, including empty days */
    public function dailyTotals(array $filters): Collection
    {
        $rows = $this->query($filters)
            ->toBase()
            ->selectRaw('DATE(starts_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(CarbonPeriod::create($filters['from'], $filters['to']))
            ->mapWithKeys(fn ($day) => [$day->toDateString() => (int) ($rows[$day->toDateString()] ?? 0)]);
    }

    /** Per-service totals and attendance outcomes. */
    public function byService(array $filters): Collection
    {
        $rows = $this->query($filters)
            ->toBase()
            ->selectRaw('service_id, COUNT(*) as total')
            ->selectRaw("SUM(status = 'completed') as completed")
            ->selectRaw("SUM(status = 'no_show') as no_show")
            ->selectRaw("SUM(status IN ('cancelled', 'declined')) as not_held")
            ->selectRaw("SUM(status IN ('pending', 'confirmed')) as open")
            ->groupBy('service_id')
            ->get()
            ->keyBy('service_id');

        return Service::query()->orderBy('name')->get()
            ->map(function (Service $service) use ($rows) {
                $row = $rows->get($service->id);
                $completed = (int) ($row->completed ?? 0);
                $noShow = (int) ($row->no_show ?? 0);

                return (object) [
                    'service' => $service,
                    'total' => (int) ($row->total ?? 0),
                    'completed' => $completed,
                    'no_show' => $noShow,
                    'not_held' => (int) ($row->not_held ?? 0),
                    'open' => (int) ($row->open ?? 0),
                    'no_show_rate' => self::rate($noShow, $completed + $noShow),
                ];
            })
            ->filter(fn ($row) => $row->total > 0 || $row->service->is_active)
            ->values();
    }

    /**
     * Appointments per day split by outcome group, keyed by Y-m-d, including empty days.
     *
     * @return Collection<string, array{attended: int, no_show: int, not_held: int, open: int}>
     */
    public function dailyOutcomes(array $filters): Collection
    {
        $rows = $this->query($filters)
            ->toBase()
            ->selectRaw('DATE(starts_at) as day')
            ->selectRaw("SUM(status = 'completed') as attended")
            ->selectRaw("SUM(status = 'no_show') as no_show")
            ->selectRaw("SUM(status IN ('cancelled', 'declined')) as not_held")
            ->selectRaw("SUM(status IN ('pending', 'confirmed')) as open")
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        return collect(CarbonPeriod::create($filters['from'], $filters['to']))
            ->mapWithKeys(function ($day) use ($rows) {
                $row = $rows->get($day->toDateString());

                return [$day->toDateString() => [
                    'attended' => (int) ($row->attended ?? 0),
                    'no_show' => (int) ($row->no_show ?? 0),
                    'not_held' => (int) ($row->not_held ?? 0),
                    'open' => (int) ($row->open ?? 0),
                ]];
            });
    }

    /**
     * Appointments that were held or are still booked, per starting hour.
     *
     * @return Collection<int, int> keyed by hour (0-23), covering the first to last hour in use
     */
    public function byHour(array $filters): Collection
    {
        $rows = $this->query($filters)
            ->toBase()
            ->whereNotIn('status', [AppointmentStatus::Cancelled->value, AppointmentStatus::Declined->value])
            ->selectRaw('HOUR(starts_at) as hour, COUNT(*) as total')
            ->groupBy('hour')
            ->pluck('total', 'hour');

        if ($rows->isEmpty()) {
            return collect();
        }

        return collect(range((int) $rows->keys()->min(), (int) $rows->keys()->max()))
            ->mapWithKeys(fn ($h) => [$h => (int) ($rows[$h] ?? 0)]);
    }

    /**
     * Active appointments per day for the coming days, split into pending and confirmed.
     *
     * @return Collection<string, array{pending: int, confirmed: int}>
     */
    public function upcomingLoad(int $days = 7): Collection
    {
        $from = CarbonImmutable::today();
        $to = $from->addDays($days - 1);

        $rows = Appointment::query()
            ->toBase()
            ->whereBetween('starts_at', [$from->startOfDay(), $to->endOfDay()])
            ->whereIn('status', AppointmentStatus::activeValues())
            ->selectRaw('DATE(starts_at) as day')
            ->selectRaw("SUM(status = 'pending') as pending")
            ->selectRaw("SUM(status = 'confirmed') as confirmed")
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        return collect(CarbonPeriod::create($from, $to))
            ->mapWithKeys(function ($day) use ($rows) {
                $row = $rows->get($day->toDateString());

                return [$day->toDateString() => [
                    'pending' => (int) ($row->pending ?? 0),
                    'confirmed' => (int) ($row->confirmed ?? 0),
                ]];
            });
    }

    /** The same-length period immediately before the given one. */
    public static function previousPeriod(array $filters): array
    {
        $days = $filters['from']->diffInDays($filters['to']) + 1;

        return [
            'from' => $filters['from']->subDays($days),
            'to' => $filters['from']->subDay(),
        ];
    }

    /** Percentage change from $before to $now, or null when there is no baseline. */
    public static function change(int|float|null $now, int|float|null $before): ?float
    {
        if ($now === null || $before === null || $before == 0) {
            return null;
        }

        return round(($now - $before) / $before * 100, 1);
    }

    /** Share of attended-or-missed appointments that were missed, as a percentage, or null when nothing to measure. */
    public static function rate(int $part, int $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }
}

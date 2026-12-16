<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentStatusChange;
use App\Models\Service;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Charts;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public const PERIODS = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days'];

    public function __invoke(Request $request, ReportService $reports): View
    {
        $days = (int) $request->query('period', 30);
        $days = array_key_exists($days, self::PERIODS) ? $days : 30;

        $filters = [
            'from' => CarbonImmutable::today()->subDays($days - 1),
            'to' => CarbonImmutable::today(),
        ];
        $previous = ReportService::previousPeriod($filters);

        $statusCounts = $reports->statusCounts($filters);
        $previousCounts = $reports->statusCounts($previous);
        $daily = $reports->dailyOutcomes($filters);
        $byService = $reports->byService($filters);
        $byHour = $reports->byHour($filters);
        $upcoming = $reports->upcomingLoad(7);
        $newPatientsDaily = $this->newPatientsPerDay($filters);

        $total = array_sum($statusCounts);
        $previousTotal = array_sum($previousCounts);
        $attendance = ReportService::rate($statusCounts['completed'], $statusCounts['completed'] + $statusCounts['no_show']);
        $previousAttendance = ReportService::rate($previousCounts['completed'], $previousCounts['completed'] + $previousCounts['no_show']);
        $noShowRate = ReportService::rate($statusCounts['no_show'], $statusCounts['no_show'] + $statusCounts['completed']);
        $previousNoShowRate = ReportService::rate($previousCounts['no_show'], $previousCounts['no_show'] + $previousCounts['completed']);
        $newPatients = $newPatientsDaily->sum();
        $previousNewPatients = User::role(User::ROLE_PATIENT)
            ->whereBetween('created_at', [$previous['from']->startOfDay(), $previous['to']->endOfDay()])->count();

        $dayLabels = $daily->keys()->map(fn ($d) => CarbonImmutable::parse($d)->format('j M'))->all();

        return view('admin.dashboard', [
            'days' => $days,
            'periods' => self::PERIODS,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'total' => $total,
            'kpis' => [
                [
                    'label' => 'Appointments', 'value' => number_format($total), 'icon' => 'calendar2-week', 'tone' => 'teal',
                    'change' => ReportService::change($total, $previousTotal), 'good' => 'up',
                    'spark' => Charts::sparkline($daily->map(fn ($d) => array_sum($d))->all(), Charts::TEAL),
                ],
                [
                    'label' => 'Attendance rate', 'value' => $attendance === null ? '—' : $attendance.'%', 'icon' => 'person-check', 'tone' => 'blue',
                    'change' => $attendance === null || $previousAttendance === null ? null : round($attendance - $previousAttendance, 1), 'unit' => 'pts', 'good' => 'up',
                    'spark' => Charts::sparkline($daily->pluck('attended')->all(), Charts::BLUE),
                ],
                [
                    'label' => 'No-show rate', 'value' => $noShowRate === null ? '—' : $noShowRate.'%', 'icon' => 'person-x', 'tone' => 'rose',
                    'change' => $noShowRate === null || $previousNoShowRate === null ? null : round($noShowRate - $previousNoShowRate, 1), 'unit' => 'pts', 'good' => 'down',
                    'spark' => Charts::sparkline($daily->pluck('no_show')->all(), Charts::ROSE),
                ],
                [
                    'label' => 'New patients', 'value' => number_format($newPatients), 'icon' => 'person-plus', 'tone' => 'violet',
                    'change' => ReportService::change($newPatients, $previousNewPatients), 'good' => 'up',
                    'spark' => Charts::sparkline($newPatientsDaily->all(), Charts::VIOLET),
                ],
            ],
            'outcomeChart' => Charts::stackedBar($dayLabels, collect(Charts::OUTCOMES)->map(fn ($meta, $key) => [
                'label' => $meta[0], 'color' => $meta[1], 'data' => $daily->pluck($key)->all(),
            ])->values()->all()),
            'statusChart' => Charts::doughnut(collect(AppointmentStatus::cases())->map(fn ($s) => [
                'label' => $s->label(), 'value' => $statusCounts[$s->value], 'color' => $s->chartColor(),
            ])->all()),
            'serviceChart' => Charts::stackedBar(
                $byService->map(fn ($row) => $row->service->name)->all(),
                collect(Charts::OUTCOMES)->map(fn ($meta, $key) => [
                    'label' => $meta[0], 'color' => $meta[1], 'data' => $byService->pluck($key === 'attended' ? 'completed' : $key)->all(),
                ])->values()->all(),
                horizontal: true,
            ),
            'hourChart' => $byHour->isEmpty() ? null : Charts::bar(
                $byHour->keys()->map(fn ($h) => sprintf('%02d:00', $h))->all(), $byHour->all(), 'Appointments', Charts::VIOLET,
            ),
            'upcomingChart' => Charts::stackedBar(
                $upcoming->keys()->map(fn ($d) => CarbonImmutable::parse($d)->isToday() ? 'Today' : CarbonImmutable::parse($d)->format('D j'))->all(),
                [
                    ['label' => 'Confirmed', 'color' => AppointmentStatus::Confirmed->chartColor(), 'data' => $upcoming->pluck('confirmed')->all()],
                    ['label' => 'Pending', 'color' => AppointmentStatus::Pending->chartColor(), 'data' => $upcoming->pluck('pending')->all()],
                ],
            ),
            'upcomingTotal' => $upcoming->sum(fn ($d) => $d['pending'] + $d['confirmed']),
            'byService' => $byService,
            'hasServiceData' => $byService->sum('total') > 0,
            'busiestHour' => $byHour->isEmpty() ? null : $byHour->search($byHour->max()),
            'activity' => AppointmentStatusChange::query()
                ->with(['appointment.patient', 'appointment.service', 'actor'])
                ->latest('created_at')->latest('id')
                ->limit(7)
                ->get(),
            'patientCount' => User::role(User::ROLE_PATIENT)->count(),
            'staffCount' => User::role(User::STAFF_ROLES)->where('is_active', true)->count(),
            'activeServices' => Service::query()->active()->count(),
            'upcomingPending' => Appointment::query()->where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->count(),
        ]);
    }

    /** @return Collection<string, int> */
    private function newPatientsPerDay(array $filters): Collection
    {
        $rows = User::role(User::ROLE_PATIENT)
            ->toBase()
            ->whereBetween('users.created_at', [$filters['from']->startOfDay(), $filters['to']->endOfDay()])
            ->selectRaw('DATE(users.created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(CarbonPeriod::create($filters['from'], $filters['to']))
            ->mapWithKeys(fn ($day) => [$day->toDateString() => (int) ($rows[$day->toDateString()] ?? 0)]);
    }
}

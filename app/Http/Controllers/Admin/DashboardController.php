<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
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

        $statusCounts = $reports->statusCounts($filters);
        $daily = $reports->dailyTotals($filters);

        return view('admin.dashboard', [
            'days' => $days,
            'periods' => self::PERIODS,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'total' => array_sum($statusCounts),
            'noShowRate' => ReportService::rate($statusCounts['no_show'], $statusCounts['no_show'] + $statusCounts['completed']),
            'byService' => $reports->byService($filters),
            'patientCount' => User::role(User::ROLE_PATIENT)->count(),
            'newPatients' => User::role(User::ROLE_PATIENT)->where('created_at', '>=', $filters['from'])->count(),
            'staffCount' => User::role(User::STAFF_ROLES)->where('is_active', true)->count(),
            'activeServices' => Service::query()->active()->count(),
            'upcomingPending' => Appointment::query()->where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->count(),
            'upcomingConfirmed' => Appointment::query()->where('status', AppointmentStatus::Confirmed)->where('starts_at', '>=', now())->count(),
            'trendChart' => $this->trendChart($daily),
        ]);
    }

    private function trendChart($daily): array
    {
        return [
            'type' => 'bar',
            'data' => [
                'labels' => $daily->keys()->map(fn ($d) => CarbonImmutable::parse($d)->format('j M'))->values(),
                'datasets' => [[
                    'label' => 'Appointments',
                    'data' => $daily->values(),
                    'backgroundColor' => '#0f6b6f',
                    'borderRadius' => 2,
                    'maxBarThickness' => 22,
                ]],
            ],
            'options' => [
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => [
                    'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
                    'x' => ['grid' => ['display' => false]],
                ],
            ],
        ];
    }
}

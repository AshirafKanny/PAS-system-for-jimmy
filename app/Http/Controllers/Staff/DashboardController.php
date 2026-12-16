<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentStatusChange;
use App\Services\ReportService;
use App\Support\Charts;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports): View
    {
        $today = Appointment::query()
            ->whereDate('starts_at', today())
            ->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::Declined])
            ->with(['patient', 'service'])
            ->orderBy('starts_at')
            ->get();

        $pending = Appointment::query()
            ->where('status', AppointmentStatus::Pending)
            ->where('starts_at', '>=', now())
            ->with(['patient', 'service'])
            ->orderBy('starts_at')
            ->limit(8)
            ->get();

        $awaitingAttendance = Appointment::query()
            ->where('status', AppointmentStatus::Confirmed)
            ->where('starts_at', '<', now())
            ->with(['patient', 'service'])
            ->orderBy('starts_at')
            ->limit(10)
            ->get();

        $recentChanges = AppointmentStatusChange::query()
            ->where('created_at', '>=', now()->subDays(7))
            ->where(fn ($q) => $q
                ->whereIn('to_status', [AppointmentStatus::Cancelled, AppointmentStatus::Declined])
                ->orWhereColumn('from_starts_at', '!=', 'to_starts_at'))
            ->with(['appointment.patient', 'appointment.service', 'actor'])
            ->latest('created_at')
            ->limit(8)
            ->get();

        $upcoming = $reports->upcomingLoad(7);

        return view('staff.dashboard', [
            'upcomingTotal' => $upcoming->sum(fn ($d) => $d['pending'] + $d['confirmed']),
            'upcomingChart' => Charts::stackedBar(
                $upcoming->keys()->map(fn ($d) => CarbonImmutable::parse($d)->isToday() ? 'Today' : CarbonImmutable::parse($d)->format('D j'))->all(),
                [
                    ['label' => 'Confirmed', 'color' => AppointmentStatus::Confirmed->chartColor(), 'data' => $upcoming->pluck('confirmed')->all()],
                    ['label' => 'Pending', 'color' => AppointmentStatus::Pending->chartColor(), 'data' => $upcoming->pluck('pending')->all()],
                ],
            ),
            'today' => $today,
            'pending' => $pending,
            'pendingTotal' => Appointment::query()->where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->count(),
            'awaitingAttendance' => $awaitingAttendance,
            'recentChanges' => $recentChanges,
            'counts' => [
                'today' => $today->count(),
                'confirmed' => $today->where('status', AppointmentStatus::Confirmed)->count(),
                'completed' => $today->where('status', AppointmentStatus::Completed)->count(),
                'no_show' => $today->where('status', AppointmentStatus::NoShow)->count(),
            ],
        ]);
    }
}

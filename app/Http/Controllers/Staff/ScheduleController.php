<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'view' => ['nullable', 'in:day,week,month'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ]);

        $view = $validated['view'] ?? 'week';
        $date = isset($validated['date']) ? CarbonImmutable::parse($validated['date']) : CarbonImmutable::today();
        $serviceId = $validated['service_id'] ?? null;

        [$from, $to, $previous, $next] = match ($view) {
            'day' => [$date->startOfDay(), $date->endOfDay(), $date->subDay(), $date->addDay()],
            'week' => [$date->startOfWeek(), $date->endOfWeek(), $date->subWeek(), $date->addWeek()],
            'month' => [$date->startOfMonth(), $date->endOfMonth(), $date->subMonthNoOverflow(), $date->addMonthNoOverflow()],
        };

        $appointments = Appointment::query()
            ->whereBetween('starts_at', [$from, $to])
            ->whereNotIn('status', [AppointmentStatus::Cancelled, AppointmentStatus::Declined])
            ->when($serviceId, fn ($q) => $q->where('service_id', $serviceId))
            ->with(['patient', 'service'])
            ->orderBy('starts_at')
            ->get();

        return view('staff.schedule', [
            'view' => $view,
            'date' => $date,
            'from' => $from,
            'to' => $to,
            'previous' => $previous,
            'next' => $next,
            'serviceId' => $serviceId,
            'services' => Service::query()->orderBy('name')->pluck('name', 'id'),
            'appointments' => $appointments,
            'byDay' => $appointments->groupBy(fn (Appointment $a) => $a->starts_at->toDateString()),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RescheduleAppointmentRequest;
use App\Models\Appointment;
use App\Models\Service;
use App\Services\AppointmentLifecycle;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\BookingRules;
use App\Support\SlotPicker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(private readonly AppointmentLifecycle $lifecycle) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $appointments = Appointment::query()
            ->with(['patient', 'service'])
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q
                    ->where('reference', 'like', $like)
                    ->orWhereHas('patient', fn ($p) => $p
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like)));
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['service_id'] ?? null, fn ($q, $id) => $q->where('service_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('starts_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('starts_at', '<=', $to.' 23:59:59'))
            ->orderByDesc('starts_at')
            ->paginate(20)
            ->withQueryString();

        return view('staff.appointments.index', [
            'appointments' => $appointments,
            'filters' => $filters,
            'services' => Service::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(Appointment $appointment): View
    {
        $appointment->load(['patient.patientProfile', 'service', 'statusChanges.actor']);

        return view('staff.appointments.show', [
            'appointment' => $appointment,
            'canReview' => Gate::allows('review', $appointment),
            'canCancel' => Gate::allows('cancel', $appointment),
            'canReschedule' => Gate::allows('reschedule', $appointment),
            'canRecordAttendance' => Gate::allows('recordAttendance', $appointment),
        ]);
    }

    public function confirm(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('review', $appointment);
        $this->lifecycle->confirm($appointment, $request->user());

        return back()->with('success', "Appointment {$appointment->reference} confirmed. The patient has been notified.");
    }

    public function decline(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('review', $appointment);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->lifecycle->decline($appointment, $request->user(), $validated['reason']);

        return redirect()->route('staff.appointments.show', $appointment)->with('success', "Request {$appointment->reference} declined. The patient has been notified.");
    }

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->lifecycle->cancel($appointment, $request->user(), $validated['reason']);

        return redirect()->route('staff.appointments.show', $appointment)->with('success', "Appointment {$appointment->reference} cancelled. The patient has been notified.");
    }

    public function attendance(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('recordAttendance', $appointment);
        $validated = $request->validate(['outcome' => ['required', Rule::in([AppointmentStatus::Completed->value, AppointmentStatus::NoShow->value])]]);

        $validated['outcome'] === AppointmentStatus::Completed->value
            ? $this->lifecycle->markCompleted($appointment, $request->user())
            : $this->lifecycle->markNoShow($appointment, $request->user());

        return back()->with('success', "Attendance recorded for {$appointment->reference}.");
    }

    public function editTime(Request $request, Appointment $appointment, AvailabilityService $availability, BookingRules $rules): View
    {
        Gate::authorize('reschedule', $appointment);

        return view('staff.appointments.reschedule', [
            'appointment' => $appointment->load(['service', 'patient']),
            'picker' => SlotPicker::fromRequest($request, $appointment->service, $availability, $rules),
        ]);
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment, BookingService $booking): RedirectResponse
    {
        Gate::authorize('reschedule', $appointment);

        $appointment = $booking->reschedule($appointment, $request->start(), $request->user(), $request->validated('reason'));

        return redirect()->route('staff.appointments.show', $appointment)
            ->with('success', "Appointment moved to {$appointment->starts_at->format('D j M, H:i')}. The patient has been notified.");
    }
}

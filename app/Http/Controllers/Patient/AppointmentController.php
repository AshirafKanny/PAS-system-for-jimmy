<?php

namespace App\Http\Controllers\Patient;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RescheduleAppointmentRequest;
use App\Models\Appointment;
use App\Services\AppointmentLifecycle;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\BookingRules;
use App\Support\SlotPicker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'past' ? 'past' : 'upcoming';
        $query = $request->user()->appointments()->with('service');

        $appointments = $tab === 'upcoming'
            ? $query->upcoming()->get()
            : $query->where(fn ($q) => $q->where('starts_at', '<', now())->orWhereNotIn('status', AppointmentStatus::activeValues()))
                ->latest('starts_at')->paginate(10)->withQueryString();

        return view('patient.appointments.index', compact('appointments', 'tab'));
    }

    public function show(Appointment $appointment): View
    {
        Gate::authorize('view', $appointment);

        $appointment->load(['service', 'statusChanges.actor']);

        return view('patient.appointments.show', [
            'appointment' => $appointment,
            'canCancel' => Gate::inspect('cancel', $appointment),
            'canReschedule' => Gate::inspect('reschedule', $appointment),
        ]);
    }

    public function cancel(Request $request, Appointment $appointment, AppointmentLifecycle $lifecycle): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);

        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $lifecycle->cancel($appointment, $request->user(), $validated['reason'] ?? null);

        return redirect()->route('patient.appointments.show', $appointment)->with('success', 'Your appointment has been cancelled.');
    }

    public function editTime(Request $request, Appointment $appointment, AvailabilityService $availability, BookingRules $rules): View
    {
        Gate::authorize('reschedule', $appointment);

        return view('patient.appointments.reschedule', [
            'appointment' => $appointment->load('service'),
            'picker' => SlotPicker::fromRequest($request, $appointment->service, $availability, $rules),
            'requiresApproval' => $rules->requiresApproval(),
        ]);
    }

    public function reschedule(RescheduleAppointmentRequest $request, Appointment $appointment, BookingService $booking): RedirectResponse
    {
        Gate::authorize('reschedule', $appointment);

        $appointment = $booking->reschedule($appointment, $request->start(), $request->user(), $request->validated('reason'));

        return redirect()->route('patient.appointments.show', $appointment)->with('success', 'Your appointment has been moved to '.$appointment->starts_at->format('l j F, H:i').'.');
    }
}

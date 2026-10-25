<?php

namespace App\Http\Controllers\Patient;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BookAppointmentRequest;
use App\Models\Service;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\BookingRules;
use App\Support\Slot;
use App\Support\SlotPicker;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class BookingController extends Controller
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly BookingRules $rules,
    ) {}

    public function services(): View
    {
        return view('patient.book.services', [
            'services' => Service::query()->active()->has('availabilityWindows')->orderBy('name')->get(),
        ]);
    }

    public function slots(Request $request, Service $service): View
    {
        abort_unless($service->is_active, 404);

        return view('patient.book.slots', [
            'service' => $service,
            'picker' => SlotPicker::fromRequest($request, $service, $this->availability, $this->rules),
        ]);
    }

    public function review(Request $request, Service $service): View|RedirectResponse
    {
        abort_unless($service->is_active, 404);

        try {
            $start = CarbonImmutable::createFromFormat(BookAppointmentRequest::TIME_FORMAT, (string) $request->query('start'));
        } catch (Throwable) {
            $start = null;
        }

        $slot = $start
            ? $this->availability->slotsForDate($service, $start)->first(fn (Slot $s) => $s->start->equalTo($start) && $s->isAvailable())
            : null;

        if (! $slot) {
            return redirect()->route('patient.book.slots', $service)
                ->with('error', 'That time is no longer available. Please choose another.');
        }

        return view('patient.book.review', [
            'service' => $service,
            'slot' => $slot,
            'requiresApproval' => $this->rules->requiresApproval(),
            'rules' => $this->rules->all(),
        ]);
    }

    public function store(BookAppointmentRequest $request, Service $service, BookingService $booking): RedirectResponse
    {
        $appointment = $booking->book($request->user(), $service, $request->start(), $request->validated('patient_note'), $request->user());

        return redirect()->route('patient.appointments.show', $appointment)->with('success', $appointment->status === AppointmentStatus::Pending
            ? "Request sent. Your reference is {$appointment->reference}. We will notify you when staff have confirmed it."
            : "Appointment booked. Your reference is {$appointment->reference}.");
    }
}

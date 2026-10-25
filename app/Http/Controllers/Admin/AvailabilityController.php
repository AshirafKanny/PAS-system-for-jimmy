<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AvailabilityWindow;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function edit(Service $service): View
    {
        return view('admin.services.hours', [
            'service' => $service,
            'windowsByDay' => $service->availabilityWindows()->get()->groupBy('day_of_week'),
            'affected' => session('affected_window') ? $this->affectedAppointments(AvailabilityWindow::find(session('affected_window'))) : collect(),
        ]);
    }

    public function store(Request $request, Service $service): RedirectResponse
    {
        $data = $request->validate([
            'day_of_week' => ['required', 'integer', Rule::in(array_keys(AvailabilityWindow::DAY_NAMES))],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], ['end_time.after' => 'The closing time must be later than the opening time.']);

        $overlaps = $service->availabilityWindows()
            ->where('day_of_week', $data['day_of_week'])
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages(['start_time' => 'These hours overlap existing hours on the same day.']);
        }

        $window = $service->availabilityWindows()->create($data);
        $this->audit->log('availability.added', $window, $data + ['service_id' => $service->id]);

        return back()->with('success', 'Opening hours added for '.AvailabilityWindow::DAY_NAMES[$data['day_of_week']].'.');
    }

    public function destroy(Request $request, Service $service, AvailabilityWindow $window): RedirectResponse
    {
        $affected = $this->affectedAppointments($window);

        if ($affected->isNotEmpty() && ! $request->boolean('confirm_affected')) {
            return back()->with('affected_window', $window->id);
        }

        $this->audit->log('availability.removed', $window, [
            'service_id' => $service->id,
            'day_of_week' => $window->day_of_week,
            'start_time' => $window->start_time,
            'end_time' => $window->end_time,
            'affected_appointments' => $affected->count(),
        ]);
        $window->delete();

        $message = 'Opening hours removed.';
        if ($affected->isNotEmpty()) {
            $message .= " {$affected->count()} upcoming appointment(s) in those hours are still scheduled; review them with the patients.";
        }

        return back()->with('success', $message);
    }

    /** Upcoming active appointments that fall within the window's hours. */
    private function affectedAppointments(?AvailabilityWindow $window): Collection
    {
        if (! $window) {
            return collect();
        }

        return Appointment::query()
            ->where('service_id', $window->service_id)
            ->active()
            ->where('starts_at', '>=', now())
            ->with('patient')
            ->orderBy('starts_at')
            ->get()
            ->filter(fn (Appointment $a) => $a->starts_at->dayOfWeek === $window->day_of_week
                && $a->starts_at->format('H:i:s') >= $window->start_time
                && $a->starts_at->format('H:i:s') < $window->end_time)
            ->values();
    }
}

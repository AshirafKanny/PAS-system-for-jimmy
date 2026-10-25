<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.services.index', [
            'services' => Service::query()
                ->withCount('availabilityWindows')
                ->withCount(['appointments as upcoming_count' => fn ($q) => $q->active()->where('starts_at', '>=', now())])
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.services.form', ['service' => new Service(['duration_minutes' => 30, 'capacity' => 1, 'is_active' => true])]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $service = Service::create($request->validated());
        $this->audit->log('service.created', $service, $request->validated());

        return redirect()->route('admin.services.hours', $service)
            ->with('success', "Service \"{$service->name}\" created. Add its opening hours so patients can book it.");
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', [
            'service' => $service,
            'upcomingCount' => $this->upcomingCount($service),
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $data = $request->validated();
        $upcoming = $this->upcomingCount($service);

        // Existing bookings were made on the current slot grid; changing the length
        // would let new slots overlap them without being counted against capacity.
        if ((int) $data['duration_minutes'] !== $service->duration_minutes && $upcoming > 0) {
            throw ValidationException::withMessages([
                'duration_minutes' => "The appointment length cannot change while {$upcoming} upcoming appointment(s) exist. Reschedule or cancel them first, or create a new service.",
            ]);
        }

        $service->fill($data);
        $changes = $service->getDirty();
        $service->save();

        if ($changes) {
            $this->audit->log('service.updated', $service, ['changes' => $changes]);
        }

        $message = "Service \"{$service->name}\" saved.";
        if (array_key_exists('is_active', $changes) && ! $service->is_active && $upcoming > 0) {
            $message .= " It no longer accepts bookings. Its {$upcoming} upcoming appointment(s) remain scheduled.";
        }

        return redirect()->route('admin.services.index')->with('success', $message);
    }

    private function upcomingCount(Service $service): int
    {
        return $service->appointments()->active()->where('starts_at', '>=', now())->count();
    }
}

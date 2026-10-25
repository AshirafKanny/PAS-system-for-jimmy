<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Closure;
use App\Models\Service;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ClosureController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.closures.index', [
            'upcoming' => Closure::query()->with('service')->where('ends_at', '>=', now())->orderBy('starts_at')->get(),
            'past' => Closure::query()->with('service')->where('ends_at', '<', now())->latest('starts_at')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.closures.create', [
            'services' => Service::query()->orderBy('name')->pluck('name', 'id'),
            'affected' => collect(session('affected_ids', []))->isNotEmpty()
                ? Appointment::query()->with(['patient', 'service'])->whereKey(session('affected_ids'))->orderBy('starts_at')->get()
                : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'all_day' => ['boolean'],
            'start_time' => ['exclude_if:all_day,1', 'required', 'date_format:H:i'],
            'end_time' => ['exclude_if:all_day,1', 'required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'end_time.after' => 'The end time must be later than the start time.',
        ]);

        $allDay = $request->boolean('all_day');
        $startsAt = CarbonImmutable::parse($data['start_date'].' '.($allDay ? '00:00' : $data['start_time']));
        $endsAt = $allDay
            ? CarbonImmutable::parse($data['end_date'])->addDay()->startOfDay()
            : CarbonImmutable::parse($data['end_date'].' '.$data['end_time']);

        $affected = $this->affectedAppointments($data['service_id'] ?? null, $startsAt, $endsAt);

        if ($affected->isNotEmpty() && ! $request->boolean('confirm_affected')) {
            return back()->withInput()->with('affected_ids', $affected->pluck('id')->all());
        }

        $closure = new Closure([
            'service_id' => $data['service_id'] ?? null,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'reason' => $data['reason'],
        ]);
        $closure->created_by = $request->user()->id;
        $closure->save();

        $this->audit->log('closure.created', $closure, [
            'service_id' => $closure->service_id,
            'starts_at' => $startsAt->toDateTimeString(),
            'ends_at' => $endsAt->toDateTimeString(),
            'affected_appointments' => $affected->count(),
        ]);

        $message = 'Closure saved. No new bookings will be accepted during this period.';
        if ($affected->isNotEmpty()) {
            $message .= " {$affected->count()} existing appointment(s) fall within it and have not been changed. Reschedule or cancel them from the appointment list.";
        }

        return redirect()->route('admin.closures.index')->with('success', $message);
    }

    public function destroy(Closure $closure): RedirectResponse
    {
        $this->audit->log('closure.removed', $closure, [
            'service_id' => $closure->service_id,
            'starts_at' => $closure->starts_at->toDateTimeString(),
            'ends_at' => $closure->ends_at->toDateTimeString(),
            'reason' => $closure->reason,
        ]);
        $closure->delete();

        return back()->with('success', 'Closure removed. Those times are open for booking again.');
    }

    private function affectedAppointments(?int $serviceId, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Appointment::query()
            ->active()
            ->when($serviceId, fn ($q) => $q->where('service_id', $serviceId))
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->get(['id']);
    }
}

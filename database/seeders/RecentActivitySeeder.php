<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Exceptions\SchedulingException;
use App\Models\Appointment;
use App\Models\AppointmentStatusChange;
use App\Models\Service;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Brings the sample data up to date without touching anything else:
 * closes off stale sample appointments, fills the days since the last
 * sample visit, adds today's clinic and books the coming two weeks.
 *
 * Only sample patients (example.com/.org/.net and pas.test addresses) are used.
 * Run with: php artisan db:seed --class=RecentActivitySeeder
 */
class RecentActivitySeeder extends Seeder
{
    private const SAMPLE_EMAIL = '/@(example\.(com|org|net)|pas\.test)$/';

    /** @var array<string, int> seats used per service and start time */
    private array $seats = [];

    /** @var array<int, array<string, true>> days on which each patient already has a visit */
    private array $busy = [];

    public function run(BookingService $booking, AvailabilityService $availability): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Sample data must not be added to a production database.');
        }

        // Sample patients have made-up addresses: never send them real email or notifications.
        Notification::fake();

        $patients = User::role(User::ROLE_PATIENT)->where('is_active', true)->get()
            ->filter(fn (User $u) => preg_match(self::SAMPLE_EMAIL, $u->email))
            ->values();
        $scheduler = User::role(User::ROLE_SCHEDULER)->first() ?? User::role(User::ROLE_ADMIN)->firstOrFail();
        $services = Service::query()->active()->with('availabilityWindows')->get();

        if ($patients->isEmpty() || $services->isEmpty()) {
            $this->command?->warn('No sample patients or active services found; nothing to do.');

            return;
        }

        $this->loadExisting();
        $this->closeStale($patients, $scheduler);
        $this->fillHistory($services, $patients, $scheduler);
        $this->today($services, $patients, $scheduler);
        $this->upcoming($services, $patients, $scheduler, $booking, $availability);
    }

    private function loadExisting(): void
    {
        Appointment::query()
            ->where('starts_at', '>=', CarbonImmutable::today()->subDays(60))
            ->get(['patient_id', 'service_id', 'starts_at', 'seat_number', 'status'])
            ->each(function (Appointment $a) {
                $this->busy[$a->patient_id][$a->starts_at->toDateString()] = true;
                if ($a->status->isActive()) {
                    $key = $a->service_id.'|'.$a->starts_at;
                    $this->seats[$key] = max($this->seats[$key] ?? 0, (int) $a->seat_number);
                }
            });
    }

    /** Sample appointments whose time has passed but still show as pending or confirmed. */
    private function closeStale(Collection $patients, User $scheduler): void
    {
        Appointment::query()
            ->whereIn('patient_id', $patients->pluck('id'))
            ->whereIn('status', AppointmentStatus::activeValues())
            ->where('starts_at', '<', CarbonImmutable::today())
            ->get()
            ->each(function (Appointment $a) use ($scheduler) {
                $from = $a->status;
                $to = $from === AppointmentStatus::Pending
                    ? AppointmentStatus::Declined
                    : fake()->randomElement([...array_fill(0, 8, AppointmentStatus::Completed), AppointmentStatus::NoShow]);

                $a->status = $to;
                $a->seat_number = null;
                if ($to === AppointmentStatus::Declined) {
                    $a->status_reason = 'The request was not reviewed before the appointment time. Please book a new time.';
                }
                $a->save();

                $this->change($a, $from, $to, $to === AppointmentStatus::Declined ? null : $scheduler, $a->starts_at->addMinutes(20), reason: $a->status_reason);
            });
    }

    private function fillHistory(Collection $services, Collection $patients, User $scheduler): void
    {
        $last = Appointment::query()->where('starts_at', '<', CarbonImmutable::today())->max('starts_at');
        $from = $last
            ? CarbonImmutable::parse($last)->startOfDay()->addDay()->max(CarbonImmutable::today()->subDays(60))
            : CarbonImmutable::today()->subDays(60);

        for ($day = $from; $day->lt(CarbonImmutable::today()); $day = $day->addDay()) {
            if ($day->isWeekend()) {
                continue;
            }

            foreach ($services as $service) {
                $count = fake()->numberBetween(2, $service->capacity > 1 ? 7 : 5);
                for ($i = 0; $i < $count; $i++) {
                    $start = $this->randomStart($service, $day);
                    $status = fake()->randomElement([
                        ...array_fill(0, 14, AppointmentStatus::Completed),
                        AppointmentStatus::NoShow, AppointmentStatus::NoShow,
                        AppointmentStatus::Cancelled, AppointmentStatus::Cancelled,
                        AppointmentStatus::Declined,
                    ]);
                    $this->insert($service, $patients, $start, $status, $scheduler);
                }
            }
        }
    }

    /** Today's clinic: earlier visits have outcomes, later ones are still booked. */
    private function today(Collection $services, Collection $patients, User $scheduler): void
    {
        $day = CarbonImmutable::today();
        if ($day->isSunday()) {
            return;
        }

        foreach ($services as $service) {
            $count = fake()->numberBetween(4, $service->capacity > 1 ? 9 : 7);
            for ($i = 0; $i < $count; $i++) {
                $start = $this->randomStart($service, $day, spread: 14);
                if ($start === null) {
                    continue;
                }

                $status = match (true) {
                    $start->addMinutes($service->duration_minutes)->isFuture() => fake()->randomElement([AppointmentStatus::Confirmed, AppointmentStatus::Confirmed, AppointmentStatus::Confirmed, AppointmentStatus::Pending]),
                    $start->gt(now()->subHour()) => AppointmentStatus::Confirmed,
                    default => fake()->randomElement([...array_fill(0, 7, AppointmentStatus::Completed), AppointmentStatus::NoShow, AppointmentStatus::Confirmed]),
                };
                $this->insert($service, $patients, $start, $status, $scheduler);
            }
        }
    }

    /** Future bookings go through the real booking service so every rule is respected. */
    private function upcoming(Collection $services, Collection $patients, User $scheduler, BookingService $booking, AvailabilityService $availability): void
    {
        $slots = $services->mapWithKeys(fn (Service $s) => [
            $s->id => $availability->slotsForRange($s, CarbonImmutable::today()->addDay(), CarbonImmutable::today()->addDays(14))
                ->flatten()->filter->isAvailable()->values(),
        ]);

        foreach ($patients->shuffle() as $patient) {
            foreach (range(1, fake()->numberBetween(1, 2)) as $ignored) {
                $service = $services->random();
                if ($slots[$service->id]->isEmpty()) {
                    continue;
                }

                try {
                    $booking->book($patient, $service, $slots[$service->id]->random()->start, null, fake()->boolean(55) ? $scheduler : $patient);
                } catch (SchedulingException) {
                    // The patient's limit or the slot was reached; skip.
                }
            }
        }
    }

    private function randomStart(Service $service, CarbonImmutable $day, int $spread = 8): ?CarbonImmutable
    {
        $windows = $service->availabilityWindows->where('day_of_week', $day->dayOfWeek)->values();
        if ($windows->isEmpty()) {
            return null;
        }

        $window = $windows->random();
        $start = $day->setTimeFromTimeString($window->start_time)
            ->addMinutes($service->duration_minutes * fake()->numberBetween(0, $spread));

        return $start->addMinutes($service->duration_minutes)->format('H:i:s') <= $window->end_time ? $start : null;
    }

    private function insert(Service $service, Collection $patients, ?CarbonImmutable $start, AppointmentStatus $status, User $scheduler): void
    {
        if ($start === null) {
            return;
        }

        $key = $service->id.'|'.$start;
        $seat = ($this->seats[$key] ?? 0) + 1;
        if ($seat > $service->capacity) {
            return;
        }

        $free = $patients->reject(fn (User $p) => isset($this->busy[$p->id][$start->toDateString()]));
        if ($free->isEmpty()) {
            return;
        }
        $patient = $free->random();
        $this->busy[$patient->id][$start->toDateString()] = true;
        if ($status->isActive()) {
            $this->seats[$key] = $seat;
        }

        $requestedAt = $start->subDays(fake()->numberBetween(1, 12))->setTime(fake()->numberBetween(7, 20), fake()->numberBetween(0, 59));

        $appointment = new Appointment;
        $appointment->reference = Appointment::newReference();
        $appointment->patient_id = $patient->id;
        $appointment->service_id = $service->id;
        $appointment->starts_at = $start;
        $appointment->ends_at = $start->addMinutes($service->duration_minutes);
        $appointment->status = $status;
        $appointment->seat_number = $status->isActive() ? $seat : null;
        $appointment->status_reason = $status === AppointmentStatus::Declined ? 'Requested time is reserved for a clinic session.' : null;
        $appointment->created_at = $requestedAt;
        $appointment->updated_at = $requestedAt;
        $appointment->save();

        $this->change($appointment, null, AppointmentStatus::Pending, $patient, $requestedAt, $start);

        match ($status) {
            AppointmentStatus::Pending => null,
            AppointmentStatus::Declined => $this->change($appointment, AppointmentStatus::Pending, $status, $scheduler, $requestedAt->addHours(3), reason: $appointment->status_reason),
            AppointmentStatus::Cancelled => $this->change($appointment, AppointmentStatus::Pending, $status, $patient, $requestedAt->addDay()->min($start->subHour())),
            default => $this->confirmAndClose($appointment, $status, $scheduler, $requestedAt),
        };
    }

    private function confirmAndClose(Appointment $appointment, AppointmentStatus $status, User $scheduler, CarbonImmutable $requestedAt): void
    {
        $this->change($appointment, AppointmentStatus::Pending, AppointmentStatus::Confirmed, $scheduler, $requestedAt->addHours(2));

        if ($status !== AppointmentStatus::Confirmed) {
            $this->change($appointment, AppointmentStatus::Confirmed, $status, $scheduler, $appointment->starts_at->addMinutes(20));
        }
    }

    private function change(Appointment $appointment, ?AppointmentStatus $from, AppointmentStatus $to, ?User $actor, CarbonImmutable $at, $toStart = null, ?string $reason = null): void
    {
        $change = new AppointmentStatusChange([
            'from_status' => $from,
            'to_status' => $to,
            'to_starts_at' => $toStart,
            'changed_by' => $actor?->id,
            'reason' => $reason,
        ]);
        $change->created_at = $at->min(now());
        $appointment->statusChanges()->save($change);
    }
}

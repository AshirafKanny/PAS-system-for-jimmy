<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Exceptions\SchedulingException;
use App\Models\Appointment;
use App\Models\AppointmentStatusChange;
use App\Models\Closure;
use App\Models\Service;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Support\Slot;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Synthetic demonstration data. Every person, phone number and appointment
 * here is fictional. Never run against a database holding real patient data.
 */
class DemoSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Password123';

    public function run(BookingService $booking, AvailabilityService $availability): void
    {
        fake()->seed(2026);

        $admin = $this->staff('System Administrator', 'admin@pas.test', User::ROLE_ADMIN);
        $scheduler = $this->staff('Grace Nakato', 'scheduler@pas.test', User::ROLE_SCHEDULER);

        $demoPatient = User::factory()->patient()->create([
            'name' => 'Daniel Okello',
            'email' => 'patient@pas.test',
            'phone' => '0772 000111',
            'password' => self::DEMO_PASSWORD,
        ]);
        $patients = User::factory()->count(24)->patient()->create()->push($demoPatient);

        $services = $this->services();
        $this->closures($admin);

        $this->pastAppointments($services, $patients, $scheduler);
        $this->upcomingAppointments($services, $patients, $demoPatient, $scheduler, $booking, $availability);
    }

    private function staff(string $name, string $email, string $role): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
            'phone' => null,
            'password' => self::DEMO_PASSWORD,
        ]);
        $user->assignRole($role);

        return $user;
    }

    /** @return array<int, Service> */
    private function services(): array
    {
        $weekdays = [1, 2, 3, 4, 5];

        $definitions = [
            ['General consultation', 'A first or general visit. Please arrive 15 minutes before your appointment time.', 30, 1,
                fn ($d) => [['08:00', '12:30'], ['14:00', '17:00']]],
            ['Review visit', 'A scheduled follow-up after a previous visit.', 20, 1,
                fn ($d) => [['08:00', '12:30'], ['14:00', '16:00']]],
            ['Medication refill collection', 'Collect a repeat prescription that has already been authorised.', 15, 3,
                fn ($d) => $d === 6 ? [['09:00', '12:00']] : [['08:00', '13:00']]],
        ];

        $services = [];
        foreach ($definitions as [$name, $description, $duration, $capacity, $windows]) {
            $service = Service::create([
                'name' => $name,
                'description' => $description,
                'duration_minutes' => $duration,
                'capacity' => $capacity,
            ]);

            $days = $capacity > 1 ? [...$weekdays, 6] : $weekdays;
            foreach ($days as $day) {
                foreach ($windows($day) as [$start, $end]) {
                    $service->availabilityWindows()->create(['day_of_week' => $day, 'start_time' => $start, 'end_time' => $end]);
                }
            }

            $services[] = $service;
        }

        return $services;
    }

    private function closures(User $admin): void
    {
        $year = now()->year;

        foreach ([["$year-12-25", 'Christmas Day (public holiday)'], ["$year-12-26", 'Boxing Day (public holiday)']] as [$date, $reason]) {
            $closure = new Closure([
                'starts_at' => CarbonImmutable::parse($date)->startOfDay(),
                'ends_at' => CarbonImmutable::parse($date)->addDay()->startOfDay(),
                'reason' => $reason,
            ]);
            $closure->created_by = $admin->id;
            $closure->save();
        }
    }

    /** Historical appointments, inserted directly because the booking rules reject past times. */
    private function pastAppointments(array $services, $patients, User $scheduler): void
    {
        $used = [];
        $busy = [];

        for ($daysAgo = 60; $daysAgo >= 1; $daysAgo--) {
            $day = CarbonImmutable::today()->subDays($daysAgo);
            if ($day->isWeekend()) {
                continue;
            }

            foreach ($services as $service) {
                $count = fake()->numberBetween(1, $service->capacity > 1 ? 6 : 4);

                for ($i = 0; $i < $count; $i++) {
                    $window = $service->availabilityWindows->firstWhere('day_of_week', $day->dayOfWeek);
                    if (! $window) {
                        continue;
                    }

                    $start = $day->setTimeFromTimeString($window->start_time)
                        ->addMinutes($service->duration_minutes * fake()->numberBetween(0, 5));
                    $key = $service->id.$start;
                    if (($used[$key] ?? 0) >= $service->capacity) {
                        continue;
                    }
                    // One historical appointment per patient per day keeps the history consistent with the booking rules.
                    $free = $patients->reject(fn (User $p) => isset($busy[$p->id][$day->toDateString()]));
                    if ($free->isEmpty()) {
                        continue;
                    }
                    $patient = $free->random();
                    $busy[$patient->id][$day->toDateString()] = true;
                    $used[$key] = ($used[$key] ?? 0) + 1;

                    // Appointments in the last two days are left confirmed so attendance can be recorded in the demo.
                    $status = $daysAgo <= 2
                        ? AppointmentStatus::Confirmed
                        : fake()->randomElement([
                            ...array_fill(0, 14, AppointmentStatus::Completed),
                            AppointmentStatus::NoShow, AppointmentStatus::NoShow,
                            AppointmentStatus::Cancelled, AppointmentStatus::Cancelled,
                            AppointmentStatus::Declined,
                        ]);

                    $this->insertHistorical($service, $patient, $start, $status, $scheduler, $used[$key]);
                }
            }
        }
    }

    private function insertHistorical(Service $service, User $patient, CarbonImmutable $start, AppointmentStatus $status, User $scheduler, int $seat): void
    {
        $requestedAt = $start->subDays(fake()->numberBetween(2, 14))->setTime(fake()->numberBetween(7, 20), fake()->numberBetween(0, 59));

        $appointment = new Appointment;
        $appointment->reference = Appointment::newReference();
        $appointment->patient_id = $patient->id;
        $appointment->service_id = $service->id;
        $appointment->starts_at = $start;
        $appointment->ends_at = $start->addMinutes($service->duration_minutes);
        $appointment->status = $status;
        $appointment->seat_number = $status->isActive() ? $seat : null;
        $appointment->status_reason = match ($status) {
            AppointmentStatus::Declined => 'Requested time is reserved for a clinic session.',
            AppointmentStatus::Cancelled => null,
            default => null,
        };
        $appointment->created_at = $requestedAt;
        $appointment->updated_at = $requestedAt->addDay();
        $appointment->save();

        $this->change($appointment, null, AppointmentStatus::Pending, $patient, $requestedAt, $start);

        if ($status === AppointmentStatus::Declined) {
            $this->change($appointment, AppointmentStatus::Pending, $status, $scheduler, $requestedAt->addHours(3), null, $appointment->status_reason);

            return;
        }

        if ($status === AppointmentStatus::Cancelled) {
            $this->change($appointment, AppointmentStatus::Pending, $status, $patient, $requestedAt->addDay());

            return;
        }

        $this->change($appointment, AppointmentStatus::Pending, AppointmentStatus::Confirmed, $scheduler, $requestedAt->addHours(2));

        if ($status !== AppointmentStatus::Confirmed) {
            $this->change($appointment, AppointmentStatus::Confirmed, $status, $scheduler, $start->addMinutes(20));
        }
    }

    private function change(Appointment $appointment, ?AppointmentStatus $from, AppointmentStatus $to, User $actor, CarbonImmutable $at, $toStart = null, ?string $reason = null): void
    {
        $change = new AppointmentStatusChange([
            'from_status' => $from,
            'to_status' => $to,
            'to_starts_at' => $toStart,
            'changed_by' => $actor->id,
            'reason' => $reason,
        ]);
        $change->created_at = $at;
        $appointment->statusChanges()->save($change);
    }

    /** Future appointments go through the real booking service so every rule is respected. */
    private function upcomingAppointments(array $services, $patients, User $demoPatient, User $scheduler, BookingService $booking, AvailabilityService $availability): void
    {
        $from = CarbonImmutable::today()->addDay();
        $to = CarbonImmutable::today()->addDays(21);

        $book = function (User $patient, Service $service, Slot $slot, User $actor) use ($booking) {
            try {
                return $booking->book($patient, $service, $slot->start, null, $actor);
            } catch (SchedulingException) {
                return null;
            }
        };

        $slotsByService = collect($services)->mapWithKeys(fn (Service $s) => [
            $s->id => $availability->slotsForRange($s, $from, $to)->flatten(),
        ]);

        // The demo patient: one confirmed and one pending appointment.
        $book($demoPatient, $services[0], $slotsByService[$services[0]->id]->get(6), $scheduler);
        $book($demoPatient, $services[1], $slotsByService[$services[1]->id]->get(40), $demoPatient);

        foreach ($patients->where('id', '!=', $demoPatient->id) as $patient) {
            $service = fake()->randomElement($services);
            $slot = $slotsByService[$service->id]->random();
            $book($patient, $service, $slot, fake()->boolean(60) ? $scheduler : $patient);
        }
    }
}

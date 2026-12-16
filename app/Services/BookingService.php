<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\SchedulingException;
use App\Models\Appointment;
use App\Models\AppointmentStatusChange;
use App\Models\Service;
use App\Models\User;
use App\Notifications\AppointmentRequested;
use App\Notifications\AppointmentRescheduled;
use App\Notifications\NewAppointmentRequestAlert;
use App\Support\BookingRules;
use App\Support\Facility;
use App\Support\Slot;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Creates and moves appointments.
 *
 * Concurrency: each operation runs in a transaction that locks the patient row
 * and then the service row (always in that order, to avoid deadlocks). Requests
 * for the same service are therefore serialised and every availability check
 * sees committed data. The unique (service_id, starts_at, seat_number) index is
 * a second, database-level guarantee that a slot can never be overfilled.
 */
class BookingService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly BookingRules $rules,
        private readonly AuditLogger $audit,
        private readonly Facility $facility,
    ) {}

    public function book(User $patient, Service $service, CarbonInterface $start, ?string $note, User $actor): Appointment
    {
        $start = CarbonImmutable::parse($start);

        $appointment = $this->guardAgainstRace(fn () => DB::transaction(function () use ($patient, $service, $start, $note, $actor) {
            $this->lockPatient($patient);
            $service = Service::query()->lockForUpdate()->findOrFail($service->id);

            $slot = $this->availability->assertBookable($service, $start);
            $this->assertPatientCanHold($patient, $slot);

            $status = $actor->is($patient) && $this->rules->requiresApproval()
                ? AppointmentStatus::Pending
                : AppointmentStatus::Confirmed;

            $appointment = new Appointment(['patient_note' => $note]);
            $appointment->reference = Appointment::newReference();
            $appointment->patient_id = $patient->id;
            $appointment->service_id = $service->id;
            $appointment->starts_at = $slot->start;
            $appointment->ends_at = $slot->end;
            $appointment->status = $status;
            $appointment->seat_number = $this->freeSeat($service, $slot);
            $appointment->save();

            $this->recordChange($appointment, null, $status, null, $slot->start, $actor, null);
            $this->audit->log('appointment.created', $appointment, [
                'reference' => $appointment->reference,
                'service_id' => $service->id,
                'starts_at' => $slot->start->toDateTimeString(),
                'status' => $status->value,
            ], $actor);

            return $appointment;
        }, 3));

        $patient->notify(new AppointmentRequested($appointment->load('service')));

        if ($actor->is($patient) && ($alertEmail = $this->facility->get('request_alert_email'))) {
            Notification::route('mail', $alertEmail)
                ->notify(new NewAppointmentRequestAlert($appointment->load('patient')));
        }

        return $appointment;
    }

    public function reschedule(Appointment $appointment, CarbonInterface $newStart, User $actor, ?string $reason = null): Appointment
    {
        $newStart = CarbonImmutable::parse($newStart);
        $byPatient = $actor->id === $appointment->patient_id;

        $appointment = $this->guardAgainstRace(fn () => DB::transaction(function () use ($appointment, $newStart, $actor, $reason, $byPatient) {
            $this->lockPatient($appointment->patient);
            $service = Service::query()->lockForUpdate()->findOrFail($appointment->service_id);
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if (! $appointment->isActive()) {
                throw new SchedulingException('Only pending or confirmed appointments can be rescheduled.');
            }

            if ($appointment->starts_at->equalTo($newStart)) {
                throw new SchedulingException('Please choose a different time from the current one.');
            }

            $slot = $this->availability->assertBookable($service, $newStart);
            $this->assertPatientCanHold($appointment->patient, $slot, $appointment);

            $fromStatus = $appointment->status;
            $fromStart = $appointment->starts_at;
            $toStatus = $byPatient && $this->rules->requiresApproval() ? AppointmentStatus::Pending : $fromStatus;

            $appointment->starts_at = $slot->start;
            $appointment->ends_at = $slot->end;
            $appointment->status = $toStatus;
            $appointment->seat_number = $this->freeSeat($service, $slot);
            $appointment->status_reason = $reason;
            $appointment->reminder_sent_at = null;
            $appointment->save();

            $this->recordChange($appointment, $fromStatus, $toStatus, $fromStart, $slot->start, $actor, $reason);
            $this->audit->log('appointment.rescheduled', $appointment, [
                'reference' => $appointment->reference,
                'from' => $fromStart->toDateTimeString(),
                'to' => $slot->start->toDateTimeString(),
                'status' => $toStatus->value,
            ], $actor);

            return $appointment;
        }, 3));

        $appointment->patient->notify(new AppointmentRescheduled($appointment->load('service'), $byPatient));

        return $appointment;
    }

    private function assertPatientCanHold(User $patient, Slot $slot, ?Appointment $except = null): void
    {
        $others = Appointment::query()
            ->where('patient_id', $patient->id)
            ->active()
            ->when($except, fn ($q) => $q->whereKeyNot($except->id));

        $overlaps = (clone $others)
            ->where('starts_at', '<', $slot->end)
            ->where('ends_at', '>', $slot->start)
            ->exists();

        if ($overlaps) {
            throw new SchedulingException('You already have an appointment that overlaps this time.');
        }

        $limit = $this->rules->get('max_active_per_patient');
        if ((clone $others)->where('starts_at', '>=', now())->count() >= $limit) {
            throw new SchedulingException(
                "You can hold up to {$limit} upcoming appointments at a time. Cancel or attend an existing appointment before booking another."
            );
        }
    }

    private function freeSeat(Service $service, Slot $slot): int
    {
        $taken = Appointment::query()
            ->where('service_id', $service->id)
            ->where('starts_at', $slot->start)
            ->whereNotNull('seat_number')
            ->pluck('seat_number')
            ->all();

        for ($seat = 1; $seat <= $service->capacity; $seat++) {
            if (! in_array($seat, $taken, true)) {
                return $seat;
            }
        }

        throw new SchedulingException('That time slot has just been fully booked. Please choose another time.');
    }

    private function lockPatient(User $patient): void
    {
        User::query()->whereKey($patient->id)->lockForUpdate()->first();
    }

    private function recordChange(
        Appointment $appointment,
        ?AppointmentStatus $from,
        AppointmentStatus $to,
        ?CarbonInterface $fromStart,
        ?CarbonInterface $toStart,
        User $actor,
        ?string $reason,
    ): void {
        $appointment->statusChanges()->save(new AppointmentStatusChange([
            'from_status' => $from,
            'to_status' => $to,
            'from_starts_at' => $fromStart,
            'to_starts_at' => $toStart,
            'changed_by' => $actor->id,
            'reason' => $reason,
        ]));
    }

    /**
     * The row locks should make this unreachable; if the unique seat index is
     * ever hit regardless, report it as a lost race instead of a server error.
     */
    private function guardAgainstRace(callable $operation): Appointment
    {
        try {
            return $operation();
        } catch (UniqueConstraintViolationException) {
            throw new SchedulingException('That time slot has just been fully booked. Please choose another time.');
        }
    }
}

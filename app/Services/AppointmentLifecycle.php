<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\SchedulingException;
use App\Models\Appointment;
use App\Models\AppointmentStatusChange;
use App\Models\User;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentDeclined;
use Illuminate\Support\Facades\DB;

/** The only place an appointment's status is changed after creation. */
class AppointmentLifecycle
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function confirm(Appointment $appointment, User $actor): Appointment
    {
        return $this->transition($appointment, AppointmentStatus::Confirmed, $actor);
    }

    public function decline(Appointment $appointment, User $actor, string $reason): Appointment
    {
        return $this->transition($appointment, AppointmentStatus::Declined, $actor, $reason);
    }

    public function cancel(Appointment $appointment, User $actor, ?string $reason = null): Appointment
    {
        return $this->transition($appointment, AppointmentStatus::Cancelled, $actor, $reason);
    }

    public function markCompleted(Appointment $appointment, User $actor): Appointment
    {
        return $this->transition($appointment, AppointmentStatus::Completed, $actor);
    }

    public function markNoShow(Appointment $appointment, User $actor): Appointment
    {
        return $this->transition($appointment, AppointmentStatus::NoShow, $actor);
    }

    /** A null actor means the system made the change (for example, expiring an unreviewed request). */
    public function transition(Appointment $appointment, AppointmentStatus $to, ?User $actor, ?string $reason = null): Appointment
    {
        $appointment = DB::transaction(function () use ($appointment, $to, $actor, $reason) {
            $appointment = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
            $from = $appointment->status;

            if (! $from->canTransitionTo($to)) {
                throw new SchedulingException("A {$from->label()} appointment cannot be changed to {$to->label()}.");
            }

            if (in_array($to, [AppointmentStatus::Completed, AppointmentStatus::NoShow], true) && ! $appointment->hasStarted()) {
                throw new SchedulingException('Attendance can only be recorded once the appointment time has started.');
            }

            $appointment->status = $to;
            if (! $to->isActive()) {
                $appointment->seat_number = null;
            }
            if ($reason !== null) {
                $appointment->status_reason = $reason;
            }
            $appointment->save();

            $appointment->statusChanges()->save(new AppointmentStatusChange([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $actor?->id,
                'reason' => $reason,
            ]));

            $this->audit->log('appointment.'.$to->value, $appointment, [
                'reference' => $appointment->reference,
                'from' => $from->value,
            ], $actor);

            return $appointment;
        });

        $this->notifyPatient($appointment->load('service', 'patient'), $actor);

        return $appointment;
    }

    private function notifyPatient(Appointment $appointment, ?User $actor): void
    {
        $notification = match ($appointment->status) {
            AppointmentStatus::Confirmed => new AppointmentConfirmed($appointment),
            AppointmentStatus::Declined => new AppointmentDeclined($appointment),
            AppointmentStatus::Cancelled => new AppointmentCancelled($appointment, $actor?->id === $appointment->patient_id),
            default => null,
        };

        if ($notification) {
            $appointment->patient->notify($notification);
        }
    }
}

<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Support\Abilities;
use App\Support\BookingRules;
use Illuminate\Auth\Access\Response;

class AppointmentPolicy
{
    public function __construct(private readonly BookingRules $rules) {}

    public function view(User $user, Appointment $appointment): Response
    {
        if ($this->owns($user, $appointment) || $user->can(Abilities::APPOINTMENTS_VIEW_ALL)) {
            return Response::allow();
        }

        // 404 rather than 403, so references belonging to others are not confirmed to exist.
        return Response::denyAsNotFound();
    }

    public function cancel(User $user, Appointment $appointment): Response
    {
        if ($user->can(Abilities::APPOINTMENTS_MANAGE)) {
            return $appointment->isActive()
                ? Response::allow()
                : Response::deny('Only pending or confirmed appointments can be cancelled.');
        }

        if (! $this->owns($user, $appointment)) {
            return $this->denyNonOwner($user);
        }

        if (! $appointment->isActive()) {
            return Response::deny('This appointment can no longer be cancelled.');
        }

        if (! $this->rules->patientMayCancel($appointment)) {
            return Response::deny(sprintf(
                'Appointments can only be cancelled online at least %d hours before they start. Please contact the facility.',
                $this->rules->get('cancellation_cutoff_hours'),
            ));
        }

        return Response::allow();
    }

    public function reschedule(User $user, Appointment $appointment): Response
    {
        if ($user->can(Abilities::APPOINTMENTS_MANAGE)) {
            return $appointment->isActive()
                ? Response::allow()
                : Response::deny('Only pending or confirmed appointments can be rescheduled.');
        }

        if (! $this->owns($user, $appointment)) {
            return $this->denyNonOwner($user);
        }

        if (! $appointment->isActive()) {
            return Response::deny('This appointment can no longer be rescheduled.');
        }

        if (! $this->rules->patientMayReschedule($appointment)) {
            return Response::deny(sprintf(
                'Appointments can only be rescheduled online at least %d hours before they start. Please contact the facility.',
                $this->rules->get('reschedule_cutoff_hours'),
            ));
        }

        return Response::allow();
    }

    public function review(User $user, Appointment $appointment): Response
    {
        if (! $user->can(Abilities::APPOINTMENTS_MANAGE)) {
            return Response::deny();
        }

        return $appointment->status === AppointmentStatus::Pending
            ? Response::allow()
            : Response::deny('Only pending requests can be confirmed or declined.');
    }

    public function recordAttendance(User $user, Appointment $appointment): Response
    {
        if (! $user->can(Abilities::APPOINTMENTS_MANAGE)) {
            return Response::deny();
        }

        if ($appointment->status !== AppointmentStatus::Confirmed) {
            return Response::deny('Attendance can only be recorded for confirmed appointments.');
        }

        return $appointment->hasStarted()
            ? Response::allow()
            : Response::deny('Attendance can only be recorded once the appointment time has started.');
    }

    /** Staff who can see the record get a 403; anyone else gets a 404 so references cannot be probed. */
    private function denyNonOwner(User $user): Response
    {
        return $user->can(Abilities::APPOINTMENTS_VIEW_ALL) ? Response::deny() : Response::denyAsNotFound();
    }

    private function owns(User $user, Appointment $appointment): bool
    {
        return $appointment->patient_id === $user->id;
    }
}

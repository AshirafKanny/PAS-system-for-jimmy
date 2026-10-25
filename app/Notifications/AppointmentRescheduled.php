<?php

namespace App\Notifications;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;

class AppointmentRescheduled extends AppointmentNotification
{
    public function __construct(Appointment $appointment, public bool $byPatient)
    {
        parent::__construct($appointment);
    }

    protected function subject(): string
    {
        return 'Appointment rescheduled';
    }

    protected function message(): string
    {
        $message = $this->byPatient
            ? "Your appointment has been moved to {$this->when()}."
            : "The facility has moved your appointment to {$this->when()}.";

        if ($this->appointment->status === AppointmentStatus::Pending) {
            $message .= ' The new time is awaiting confirmation by staff.';
        }

        return $message;
    }

    protected function reason(): ?string
    {
        return $this->byPatient ? null : $this->appointment->status_reason;
    }
}

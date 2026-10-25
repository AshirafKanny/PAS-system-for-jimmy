<?php

namespace App\Notifications;

use App\Models\Appointment;

class AppointmentCancelled extends AppointmentNotification
{
    public function __construct(Appointment $appointment, public bool $byPatient)
    {
        parent::__construct($appointment);
    }

    protected function subject(): string
    {
        return 'Appointment cancelled';
    }

    protected function message(): string
    {
        return $this->byPatient
            ? "Your appointment on {$this->when()} has been cancelled as you requested."
            : "Your appointment on {$this->when()} has been cancelled by the facility.";
    }

    protected function reason(): ?string
    {
        return $this->byPatient ? null : $this->appointment->status_reason;
    }
}

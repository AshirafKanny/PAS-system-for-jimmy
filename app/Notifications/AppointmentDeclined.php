<?php

namespace App\Notifications;

class AppointmentDeclined extends AppointmentNotification
{
    protected function subject(): string
    {
        return 'Appointment request declined';
    }

    protected function message(): string
    {
        return "Your request for {$this->when()} could not be accepted. You are welcome to book another time.";
    }

    protected function reason(): ?string
    {
        return $this->appointment->status_reason;
    }
}

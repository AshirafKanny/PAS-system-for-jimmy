<?php

namespace App\Notifications;

use App\Enums\AppointmentStatus;

class AppointmentRequested extends AppointmentNotification
{
    protected function subject(): string
    {
        return $this->isConfirmed() ? 'Appointment booked' : 'Appointment request received';
    }

    protected function message(): string
    {
        return $this->isConfirmed()
            ? "Your appointment on {$this->when()} is confirmed."
            : "We have received your request for {$this->when()}. You will be notified once staff have reviewed it.";
    }

    private function isConfirmed(): bool
    {
        return $this->appointment->status === AppointmentStatus::Confirmed;
    }
}

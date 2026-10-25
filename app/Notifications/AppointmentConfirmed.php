<?php

namespace App\Notifications;

class AppointmentConfirmed extends AppointmentNotification
{
    protected function subject(): string
    {
        return 'Appointment confirmed';
    }

    protected function message(): string
    {
        return "Your appointment on {$this->when()} has been confirmed.";
    }
}

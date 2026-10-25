<?php

namespace App\Notifications;

class AppointmentReminder extends AppointmentNotification
{
    protected function subject(): string
    {
        return 'Appointment reminder';
    }

    protected function message(): string
    {
        return "This is a reminder of your appointment on {$this->when()}. If you can no longer attend, please cancel or reschedule it.";
    }
}

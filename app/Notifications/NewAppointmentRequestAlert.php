<?php

namespace App\Notifications;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Support\Facility;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email to the facility's alert address when a patient books online.
 * Sent to an address set under Facility details, not to a user account.
 * Contains the patient's name but no contact details.
 */
class NewAppointmentRequestAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Appointment $appointment)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appointment = $this->appointment;
        $needsReview = $appointment->status === AppointmentStatus::Pending;

        return (new MailMessage)
            ->subject(($needsReview ? 'New appointment request' : 'New appointment booked').' — '.$appointment->reference)
            ->greeting('Hello,')
            ->line($needsReview
                ? 'A patient has requested an appointment. It is waiting for review.'
                : 'A patient has booked an appointment. It was confirmed automatically.')
            ->line('Patient: '.$appointment->patient->name)
            ->line('Reference: '.$appointment->reference)
            ->line('Service: '.$appointment->service->name)
            ->line('Date and time: '.$appointment->starts_at->format('l j F Y, H:i'))
            ->action($needsReview ? 'Review request' : 'View appointment', route('staff.appointments.show', $appointment))
            ->line('You receive these emails because this address is set under Facility details.')
            ->salutation('Regards, '.app(Facility::class)->name());
    }
}

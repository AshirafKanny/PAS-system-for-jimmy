<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Support\Facility;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for patient-facing appointment notifications.
 *
 * Content is limited to the reference, service and time. Staff-entered reasons
 * appear only in the in-app notification (behind login), never in email.
 */
abstract class AppointmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Appointment $appointment)
    {
        $this->afterCommit();
    }

    abstract protected function subject(): string;

    abstract protected function message(): string;

    protected function reason(): ?string
    {
        return null;
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** In-app notifications are written immediately; only email goes through the queue. */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $facility = app(Facility::class);

        $mail = (new MailMessage)
            ->subject($this->subject().' — '.$this->appointment->reference)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message())
            ->line('Reference: '.$this->appointment->reference)
            ->line('Service: '.$this->appointment->service->name)
            ->line('Date and time: '.$this->appointment->starts_at->format('l j F Y, H:i'))
            ->action('View appointment', $this->url())
            ->line('Sign in to see full details. Please do not reply to this email.')
            ->salutation('Regards, '.$facility->name());

        if ($phone = $facility->get('facility_phone')) {
            $mail->line('For questions, call '.$phone.'.');
        }

        return $mail;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'appointment_id' => $this->appointment->id,
            'reference' => $this->appointment->reference,
            'title' => $this->subject(),
            'message' => $this->message(),
            'reason' => $this->reason(),
            'starts_at' => $this->appointment->starts_at->toIso8601String(),
            'url' => $this->url(),
        ];
    }

    protected function url(): string
    {
        return route('patient.appointments.show', $this->appointment);
    }

    protected function when(): string
    {
        return $this->appointment->starts_at->format('D j M Y \a\t H:i');
    }
}

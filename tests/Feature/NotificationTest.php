<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Notifications\AppointmentDeclined;
use App\Notifications\AppointmentReminder;
use App\Notifications\AppointmentRequested;
use App\Notifications\NewAppointmentRequestAlert;
use App\Support\Facility;
use App\Services\AppointmentLifecycle;
use App\Services\BookingService;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    private function confirmedAt(string $start): Appointment
    {
        $patient = $this->patient();
        $appointment = app(BookingService::class)->book($patient, $this->service(), $this->at($start), null, $patient);

        return app(AppointmentLifecycle::class)->confirm($appointment, $this->scheduler());
    }

    public function test_in_app_notification_is_stored_and_shown(): void
    {
        $patient = $this->patient();
        $appointment = app(BookingService::class)->book($patient, $this->service(), $this->at('2026-11-05 10:00'), null, $patient);

        $this->assertSame(1, $patient->unreadNotifications()->count());
        $this->actingAs($patient)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Appointment request received')
            ->assertSee($appointment->reference);
        $this->assertSame(0, $patient->unreadNotifications()->count(), 'Viewing the list marks notifications as read');
    }

    public function test_email_contains_no_staff_reason(): void
    {
        Notification::fake();
        $patient = $this->patient();
        $appointment = app(BookingService::class)->book($patient, $this->service(), $this->at('2026-11-05 10:00'), null, $patient);
        app(AppointmentLifecycle::class)->decline($appointment, $this->scheduler(), 'Internal staffing note');

        Notification::assertSentTo($patient, AppointmentDeclined::class, function (AppointmentDeclined $n) use ($patient) {
            $mail = implode(' ', $n->toMail($patient)->introLines);

            return ! str_contains($mail, 'Internal staffing note')
                && $n->toArray($patient)['reason'] === 'Internal staffing note';
        });
    }

    public function test_request_email_states_status_accurately(): void
    {
        Notification::fake();
        $patient = $this->patient();
        app(BookingService::class)->book($patient, $this->service(), $this->at('2026-11-05 10:00'), null, $patient);

        Notification::assertSentTo($patient, AppointmentRequested::class, fn ($n) => $n->toMail($patient)->subject === 'Appointment request received — '.$n->appointment->reference);
    }

    public function test_new_request_is_emailed_to_the_alert_address(): void
    {
        Notification::fake();
        app(Facility::class)->update(['request_alert_email' => 'alerts@example.test']);
        $patient = $this->patient();
        $appointment = app(BookingService::class)->book($patient, $this->service(), $this->at('2026-11-05 10:00'), null, $patient);

        Notification::assertSentOnDemand(NewAppointmentRequestAlert::class, function ($n, $channels, $notifiable) use ($appointment, $patient) {
            $mail = $n->toMail($notifiable);

            return $notifiable->routes['mail'] === 'alerts@example.test'
                && $mail->subject === 'New appointment request — '.$appointment->reference
                && in_array('Patient: '.$patient->name, $mail->introLines, true)
                && $mail->actionUrl === route('staff.appointments.show', $appointment);
        });
    }

    public function test_no_alert_when_staff_book_or_no_address_is_set(): void
    {
        Notification::fake();
        $patient = $this->patient();
        app(BookingService::class)->book($patient, $this->service(), $this->at('2026-11-05 10:00'), null, $patient);

        app(Facility::class)->update(['request_alert_email' => 'alerts@example.test']);
        app(BookingService::class)->book($this->patient(), $this->service(), $this->at('2026-11-05 11:00'), null, $this->scheduler());

        Notification::assertSentOnDemandTimes(NewAppointmentRequestAlert::class, 0);
    }

    public function test_admin_can_set_the_alert_address(): void
    {
        $this->actingAs($this->admin())->put(route('admin.facility.update'), [
            'facility_name' => 'Test Clinic',
            'request_alert_email' => 'not-an-email',
        ])->assertSessionHasErrors('request_alert_email');

        $this->actingAs($this->admin())->put(route('admin.facility.update'), [
            'facility_name' => 'Test Clinic',
            'request_alert_email' => 'alerts@example.test',
        ])->assertSessionHasNoErrors();

        $this->assertSame('alerts@example.test', app(Facility::class)->get('request_alert_email'));
    }

    public function test_reminders_are_sent_once_within_the_window(): void
    {
        Notification::fake();
        $soon = $this->confirmedAt('2026-11-03 10:00');   // 27 hours away
        $later = $this->confirmedAt('2026-11-06 10:00');  // outside 24-hour window

        $this->travelTo($this->at('2026-11-02 11:00'));    // now 23 hours before $soon
        $this->artisan('appointments:send-reminders')->expectsOutput('Reminders queued: 1')->assertSuccessful();
        $this->artisan('appointments:send-reminders')->expectsOutput('Reminders queued: 0');

        Notification::assertSentToTimes($soon->patient, AppointmentReminder::class, 1);
        Notification::assertNotSentTo($later->patient, AppointmentReminder::class);
        $this->assertNotNull($soon->fresh()->reminder_sent_at);
    }

    public function test_unreviewed_requests_expire_once_their_time_has_passed(): void
    {
        Notification::fake();
        $patient = $this->patient();
        $service = $this->service();
        $past = app(BookingService::class)->book($patient, $service, $this->at('2026-11-03 10:00'), null, $patient);
        $future = app(BookingService::class)->book($patient, $service, $this->at('2026-11-05 10:00'), null, $patient);
        $confirmed = $this->confirmedAt('2026-11-03 11:00');

        $this->travelTo($this->at('2026-11-03 12:00'));
        $this->artisan('appointments:expire-pending')->expectsOutput('Expired requests: 1')->assertSuccessful();

        $past->refresh();
        $this->assertSame(AppointmentStatus::Declined, $past->status);
        $this->assertNull($past->seat_number);
        $this->assertDatabaseHas('appointment_status_changes', ['appointment_id' => $past->id, 'to_status' => 'declined', 'changed_by' => null]);
        $this->assertSame(AppointmentStatus::Pending, $future->fresh()->status);
        $this->assertSame(AppointmentStatus::Confirmed, $confirmed->fresh()->status);
        Notification::assertSentTo($patient, AppointmentDeclined::class);

        $this->artisan('appointments:expire-pending')->expectsOutput('Expired requests: 0');
    }

    public function test_reschedule_resets_the_reminder(): void
    {
        Notification::fake();
        $appointment = $this->confirmedAt('2026-11-03 10:00');
        $this->travelTo($this->at('2026-11-02 11:00'));
        $this->artisan('appointments:send-reminders');

        app(BookingService::class)->reschedule($appointment, $this->at('2026-11-05 10:00'), $this->scheduler(), 'Moved');

        $this->assertNull($appointment->fresh()->reminder_sent_at);
    }
}

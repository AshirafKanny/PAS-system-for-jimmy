<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Exceptions\SchedulingException;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentDeclined;
use App\Notifications\AppointmentRescheduled;
use App\Services\AppointmentLifecycle;
use App\Services\BookingService;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AppointmentLifecycleTest extends TestCase
{
    private User $patient;

    private User $scheduler;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->patient = $this->patient();
        $this->scheduler = $this->scheduler();
    }

    private function pending(string $start = '2026-11-05 10:00', ?User $patient = null): Appointment
    {
        $patient ??= $this->patient;

        return app(BookingService::class)->book($patient, $this->service(), $this->at($start), null, $patient);
    }

    private function confirmed(string $start = '2026-11-05 10:00'): Appointment
    {
        return app(AppointmentLifecycle::class)->confirm($this->pending($start), $this->scheduler);
    }

    public function test_staff_can_confirm_a_pending_request(): void
    {
        $appointment = $this->pending();

        $this->actingAs($this->scheduler)->post(route('staff.appointments.confirm', $appointment))->assertSessionHas('success');

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);
        $this->assertDatabaseHas('appointment_status_changes', ['appointment_id' => $appointment->id, 'from_status' => 'pending', 'to_status' => 'confirmed', 'changed_by' => $this->scheduler->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'appointment.confirmed', 'user_id' => $this->scheduler->id]);
        Notification::assertSentTo($this->patient, AppointmentConfirmed::class);
    }

    public function test_declining_requires_a_reason_and_frees_the_slot(): void
    {
        $appointment = $this->pending();

        $this->actingAs($this->scheduler)->post(route('staff.appointments.decline', $appointment), ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->assertSame(AppointmentStatus::Pending, $appointment->fresh()->status);

        $this->actingAs($this->scheduler)->post(route('staff.appointments.decline', $appointment), ['reason' => 'Session fully allocated']);

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::Declined, $appointment->status);
        $this->assertSame('Session fully allocated', $appointment->status_reason);
        $this->assertNull($appointment->seat_number);
        Notification::assertSentTo($this->patient, AppointmentDeclined::class);
    }

    public function test_patient_can_cancel_before_the_cut_off(): void
    {
        $appointment = $this->confirmed('2026-11-05 10:00');

        $this->actingAs($this->patient)->post(route('patient.appointments.cancel', $appointment), ['reason' => 'Travelling'])
            ->assertRedirect(route('patient.appointments.show', $appointment));

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
        Notification::assertSentTo($this->patient, AppointmentCancelled::class, fn ($n) => $n->byPatient);
    }

    public function test_patient_cannot_cancel_inside_the_cut_off(): void
    {
        $appointment = $this->confirmed('2026-11-02 15:00'); // 8 hours away; cut-off is 24.

        $this->actingAs($this->patient)->post(route('patient.appointments.cancel', $appointment))->assertForbidden();

        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);
    }

    public function test_staff_can_cancel_inside_the_cut_off_with_a_reason(): void
    {
        $appointment = $this->confirmed('2026-11-02 15:00');

        $this->actingAs($this->scheduler)->post(route('staff.appointments.cancel', $appointment))->assertSessionHasErrors('reason');
        $this->actingAs($this->scheduler)->post(route('staff.appointments.cancel', $appointment), ['reason' => 'Clinician unavailable']);

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }

    public function test_patient_reschedule_moves_the_appointment_and_requires_reconfirmation(): void
    {
        $appointment = $this->confirmed('2026-11-05 10:00');

        $this->actingAs($this->patient)->get(route('patient.appointments.reschedule', [$appointment, 'date' => '2026-11-06']))->assertOk();
        $this->actingAs($this->patient)->put(route('patient.appointments.reschedule.update', $appointment), ['starts_at' => '2026-11-06T11:00'])
            ->assertRedirect(route('patient.appointments.show', $appointment));

        $appointment->refresh();
        $this->assertSame('2026-11-06 11:00:00', $appointment->starts_at->toDateTimeString());
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);
        $this->assertSame(1, Appointment::count(), 'Rescheduling keeps the same record and reference');
        $this->assertDatabaseHas('appointment_status_changes', [
            'appointment_id' => $appointment->id,
            'from_starts_at' => '2026-11-05 10:00:00',
            'to_starts_at' => '2026-11-06 11:00:00',
        ]);
        Notification::assertSentTo($this->patient, AppointmentRescheduled::class);

        // The old time is free again.
        $other = $this->patient();
        app(BookingService::class)->book($other, $appointment->service, $this->at('2026-11-05 10:00'), null, $other);
        $this->assertSame(2, Appointment::active()->count());
    }

    public function test_staff_reschedule_keeps_confirmation_and_needs_a_reason(): void
    {
        $appointment = $this->confirmed('2026-11-05 10:00');

        $this->actingAs($this->scheduler)->put(route('staff.appointments.reschedule.update', $appointment), ['starts_at' => '2026-11-06T11:00'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->scheduler)->put(route('staff.appointments.reschedule.update', $appointment), ['starts_at' => '2026-11-06T11:00', 'reason' => 'Clinic session moved']);

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->status);
        $this->assertSame('2026-11-06 11:00:00', $appointment->starts_at->toDateTimeString());
    }

    public function test_cannot_reschedule_into_a_full_slot(): void
    {
        $appointment = $this->pending('2026-11-05 10:00');
        $other = $this->patient();
        app(BookingService::class)->book($other, $appointment->service, $this->at('2026-11-06 11:00'), null, $other);

        $this->actingAs($this->patient)->put(route('patient.appointments.reschedule.update', $appointment), ['starts_at' => '2026-11-06T11:00'])
            ->assertSessionHas('error', 'That time slot has just been fully booked. Please choose another time.');

        $this->assertSame('2026-11-05 10:00:00', $appointment->fresh()->starts_at->toDateTimeString());
    }

    public function test_attendance_can_only_be_recorded_after_the_start_time(): void
    {
        $appointment = $this->confirmed('2026-11-02 10:00');

        $this->actingAs($this->scheduler)->post(route('staff.appointments.attendance', $appointment), ['outcome' => 'completed'])->assertForbidden();

        $this->travelTo($this->at('2026-11-02 10:05'));
        $this->actingAs($this->scheduler)->post(route('staff.appointments.attendance', $appointment), ['outcome' => 'completed'])->assertSessionHas('success');

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::Completed, $appointment->status);
        $this->assertNull($appointment->seat_number);
    }

    public function test_no_show_can_be_recorded(): void
    {
        $appointment = $this->confirmed('2026-11-02 10:00');
        $this->travelTo($this->at('2026-11-02 11:00'));

        $this->actingAs($this->scheduler)->post(route('staff.appointments.attendance', $appointment), ['outcome' => 'no_show']);

        $this->assertSame(AppointmentStatus::NoShow, $appointment->fresh()->status);
    }

    public function test_finished_appointments_cannot_be_changed_through_the_ui(): void
    {
        $appointment = $this->pending();
        app(AppointmentLifecycle::class)->cancel($appointment, $this->patient);

        $this->actingAs($this->scheduler)->post(route('staff.appointments.confirm', $appointment))->assertForbidden();
        $this->actingAs($this->scheduler)->post(route('staff.appointments.cancel', $appointment), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($this->scheduler)->put(route('staff.appointments.reschedule.update', $appointment), ['starts_at' => '2026-11-06T11:00', 'reason' => 'x'])->assertForbidden();
        $this->actingAs($this->patient)->post(route('patient.appointments.cancel', $appointment))->assertForbidden();

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }

    public function test_lifecycle_service_rejects_invalid_transitions_directly(): void
    {
        $appointment = $this->pending();
        $lifecycle = app(AppointmentLifecycle::class);
        $lifecycle->decline($appointment, $this->scheduler, 'Not available');

        $this->expectException(SchedulingException::class);
        $lifecycle->confirm($appointment, $this->scheduler);
    }

    public function test_confirming_a_confirmed_appointment_is_rejected(): void
    {
        $appointment = $this->confirmed();

        $this->actingAs($this->scheduler)->post(route('staff.appointments.confirm', $appointment))->assertForbidden();
    }

    public function test_appointment_pages_render_with_history(): void
    {
        $appointment = $this->confirmed();

        $this->actingAs($this->patient)->get(route('patient.appointments.show', $appointment))
            ->assertOk()->assertSee($appointment->reference)->assertSee('Cancel appointment');
        $this->actingAs($this->patient)->get(route('patient.appointments.index'))->assertOk()->assertSee($appointment->reference);
        $this->actingAs($this->scheduler)->get(route('staff.appointments.show', $appointment))
            ->assertOk()->assertSee($this->patient->phone)->assertSee('Move to another time')->assertSee('by '.$this->scheduler->name);
        $this->actingAs($this->scheduler)->get(route('staff.appointments.reschedule', $appointment))->assertOk();
    }
}

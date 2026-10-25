<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Closure;
use App\Notifications\AppointmentRequested;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingTest extends TestCase
{
    private function book($patient, $service, string $start, array $extra = [])
    {
        return $this->actingAs($patient)->post(route('patient.book.store', $service), ['starts_at' => $start] + $extra);
    }

    public function test_booking_pages_render(): void
    {
        $patient = $this->patient();
        $service = $this->service();

        $this->actingAs($patient)->get(route('patient.book'))->assertOk()->assertSee($service->name);
        $this->actingAs($patient)->get(route('patient.book.slots', [$service, 'date' => '2026-11-03']))
            ->assertOk()
            ->assertSee('Available times on Tuesday 3 November 2026')
            ->assertSee(route('patient.book.review', [$service, 'start' => '2026-11-03T10:00']), false);
        $this->actingAs($patient)->get(route('patient.book.review', [$service, 'start' => '2026-11-03T10:00']))
            ->assertOk()->assertSee('Send request');
    }

    public function test_patient_can_request_an_appointment(): void
    {
        Notification::fake();
        $patient = $this->patient();
        $service = $this->service();

        $response = $this->book($patient, $service, '2026-11-03T10:00', ['patient_note' => 'Wheelchair access please']);

        $appointment = Appointment::sole();
        $response->assertRedirect(route('patient.appointments.show', $appointment));
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);
        $this->assertMatchesRegularExpression('/^APT-[A-HJ-NP-Z2-9]{6}$/', $appointment->reference);
        $this->assertSame('2026-11-03 10:00:00', $appointment->starts_at->toDateTimeString());
        $this->assertSame('2026-11-03 10:30:00', $appointment->ends_at->toDateTimeString());
        $this->assertSame(1, $appointment->seat_number);
        $this->assertSame('Wheelchair access please', $appointment->patient_note);
        $this->assertDatabaseHas('appointment_status_changes', ['appointment_id' => $appointment->id, 'from_status' => null, 'to_status' => 'pending', 'changed_by' => $patient->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'appointment.created', 'subject_id' => $appointment->id]);
        Notification::assertSentTo($patient, AppointmentRequested::class);
    }

    public function test_auto_approval_mode_confirms_immediately(): void
    {
        $this->setRules(['approval_mode' => 'auto']);

        $this->book($this->patient(), $this->service(), '2026-11-03T10:00');

        $this->assertSame(AppointmentStatus::Confirmed, Appointment::sole()->status);
    }

    public function test_a_full_slot_cannot_be_booked_again(): void
    {
        $service = $this->service(capacity: 1);
        $this->book($this->patient(), $service, '2026-11-03T10:00');

        $this->book($this->patient(), $service, '2026-11-03T10:00')->assertSessionHas('error', 'That time slot has just been fully booked. Please choose another time.');

        $this->assertSame(1, Appointment::count());
    }

    public function test_slot_capacity_allows_exactly_that_many_patients(): void
    {
        $service = $this->service(capacity: 3);

        foreach (range(1, 4) as $i) {
            $this->book($this->patient(), $service, '2026-11-03T10:00');
        }

        $this->assertSame([1, 2, 3], Appointment::orderBy('seat_number')->pluck('seat_number')->all());
    }

    public function test_cancelled_appointment_frees_its_place(): void
    {
        $service = $this->service(capacity: 1);
        $first = $this->patient();
        $this->book($first, $service, '2026-11-03T10:00');
        $this->actingAs($first)->post(route('patient.appointments.cancel', Appointment::sole()));

        $this->book($this->patient(), $service, '2026-11-03T10:00')->assertSessionMissing('error');

        $this->assertSame(1, Appointment::active()->count());
        $this->assertNull(Appointment::where('status', 'cancelled')->sole()->seat_number);
    }

    public function test_times_outside_opening_hours_are_rejected(): void
    {
        $service = $this->service();
        $patient = $this->patient();

        foreach (['2026-11-03T07:30', '2026-11-03T17:00', '2026-11-03T10:10'] as $start) {
            $this->book($patient, $service, $start)
                ->assertSessionHas('error', 'The selected time is outside the opening hours for this service.');
        }

        $this->assertSame(0, Appointment::count());
    }

    public function test_closure_dates_are_rejected(): void
    {
        $service = $this->service();
        Closure::create(['starts_at' => '2026-11-03 00:00', 'ends_at' => '2026-11-04 00:00', 'reason' => 'Holiday']);

        $this->book($this->patient(), $service, '2026-11-03T10:00')
            ->assertSessionHas('error', 'The facility is closed at the selected time. Please choose another date.');

        $this->assertSame(0, Appointment::count());
    }

    public function test_minimum_notice_and_maximum_advance_are_enforced(): void
    {
        $service = $this->service();
        $patient = $this->patient();
        $this->setRules(['max_advance_days' => 30]);

        $this->book($patient, $service, '2026-11-02T08:30')
            ->assertSessionHas('error', 'Appointments must be booked at least 2 hour(s) in advance.');
        $this->book($patient, $service, '2026-12-03T10:00')
            ->assertSessionHas('error', 'Appointments can only be booked up to 30 days ahead.');
        $this->book($patient, $service, '2026-11-01T10:00')
            ->assertSessionHas('error');

        $this->assertSame(0, Appointment::count());
    }

    public function test_patient_cannot_hold_overlapping_appointments(): void
    {
        $patient = $this->patient();
        $this->book($patient, $this->service(), '2026-11-03T10:00');

        $this->book($patient, $this->service(), '2026-11-03T10:00')
            ->assertSessionHas('error', 'You already have an appointment that overlaps this time.');

        $this->assertSame(1, Appointment::count());
    }

    public function test_patient_upcoming_appointment_limit_is_enforced(): void
    {
        $this->setRules(['max_active_per_patient' => 2]);
        $patient = $this->patient();
        $service = $this->service();

        $this->book($patient, $service, '2026-11-03T10:00');
        $this->book($patient, $service, '2026-11-04T10:00');
        $this->book($patient, $service, '2026-11-05T10:00')->assertSessionHas('error');

        $this->assertSame(2, Appointment::count());
    }

    public function test_inactive_service_cannot_be_booked(): void
    {
        $service = $this->service(attributes: ['is_active' => false]);
        $patient = $this->patient();

        $this->actingAs($patient)->get(route('patient.book.slots', $service))->assertNotFound();
        $this->book($patient, $service, '2026-11-03T10:00')->assertSessionHas('error', 'This service is not currently accepting bookings.');
    }

    public function test_review_page_redirects_when_slot_is_no_longer_free(): void
    {
        $service = $this->service();
        $this->book($this->patient(), $service, '2026-11-03T10:00');

        $this->actingAs($this->patient())->get(route('patient.book.review', [$service, 'start' => '2026-11-03T10:00']))
            ->assertRedirect(route('patient.book.slots', $service));
    }

    public function test_invalid_booking_input_is_rejected(): void
    {
        $service = $this->service();
        $patient = $this->patient();

        $this->book($patient, $service, 'not-a-date')->assertSessionHasErrors('starts_at');
        $this->book($patient, $service, '2026-11-03T10:00', ['patient_note' => str_repeat('x', 501)])->assertSessionHasErrors('patient_note');

        $this->assertSame(0, Appointment::count());
    }

    public function test_staff_cannot_use_the_patient_booking_flow(): void
    {
        $this->actingAs($this->scheduler())->get(route('patient.book'))->assertForbidden();
    }
}

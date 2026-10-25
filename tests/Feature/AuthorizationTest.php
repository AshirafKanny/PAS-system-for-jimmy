<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Services\BookingService;
use App\Support\Abilities;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    private const STAFF_PAGES = ['/staff', '/staff/schedule', '/staff/appointments', '/staff/reports'];

    private const ADMIN_PAGES = ['/admin', '/admin/services', '/admin/services/create', '/admin/closures', '/admin/closures/create', '/admin/settings', '/admin/staff', '/admin/staff/create', '/admin/patients', '/admin/audit'];

    private function bookFor(User $patient): Appointment
    {
        return app(BookingService::class)->book($patient, $this->service(), $this->at('2026-11-05 10:00'), null, $patient);
    }

    public function test_patients_cannot_open_staff_or_admin_pages(): void
    {
        $patient = $this->patient();

        foreach ([...self::STAFF_PAGES, ...self::ADMIN_PAGES, '/staff/reports/export'] as $url) {
            $this->actingAs($patient)->get($url)->assertForbidden();
        }
    }

    public function test_schedulers_can_use_staff_pages_but_not_administration(): void
    {
        $scheduler = $this->scheduler();

        foreach (self::STAFF_PAGES as $url) {
            $this->actingAs($scheduler)->get($url)->assertOk();
        }
        foreach ([...self::ADMIN_PAGES, '/staff/reports/export'] as $url) {
            $this->actingAs($scheduler)->get($url)->assertForbidden();
        }
    }

    public function test_administrators_can_open_every_page(): void
    {
        $admin = $this->admin();

        foreach ([...self::STAFF_PAGES, ...self::ADMIN_PAGES] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_patient_cannot_see_or_change_another_patients_appointment(): void
    {
        $owner = $this->patient();
        $intruder = $this->patient();
        $appointment = $this->bookFor($owner);

        $this->actingAs($intruder)->get(route('patient.appointments.show', $appointment))->assertNotFound();
        $this->actingAs($intruder)->post(route('patient.appointments.cancel', $appointment))->assertNotFound();
        $this->actingAs($intruder)->get(route('patient.appointments.reschedule', $appointment))->assertNotFound();
        $this->actingAs($intruder)->put(route('patient.appointments.reschedule.update', $appointment), ['starts_at' => '2026-11-06T10:00'])->assertNotFound();
        $this->actingAs($intruder)->get(route('patient.appointments.index'))->assertDontSee($appointment->reference);

        $this->assertTrue($appointment->fresh()->isActive());
        $this->assertSame('2026-11-05 10:00:00', $appointment->fresh()->starts_at->toDateTimeString());
    }

    public function test_patient_cannot_use_staff_actions_on_their_own_appointment(): void
    {
        $patient = $this->patient();
        $appointment = $this->bookFor($patient);

        $this->actingAs($patient)->post(route('staff.appointments.confirm', $appointment))->assertForbidden();
        $this->actingAs($patient)->post(route('staff.appointments.decline', $appointment), ['reason' => 'x'])->assertForbidden();

        $this->assertSame('pending', $appointment->fresh()->status->value);
    }

    public function test_staff_with_view_only_access_cannot_change_appointments(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Abilities::APPOINTMENTS_VIEW_ALL);
        $appointment = $this->bookFor($this->patient());

        $this->actingAs($viewer)->get(route('staff.appointments.show', $appointment))->assertOk()->assertDontSee('Confirm appointment');
        $this->actingAs($viewer)->post(route('staff.appointments.confirm', $appointment))->assertForbidden();
        $this->actingAs($viewer)->post(route('staff.appointments.cancel', $appointment), ['reason' => 'x'])->assertForbidden();
    }

    public function test_scheduler_cannot_change_roles(): void
    {
        $scheduler = $this->scheduler();

        $this->actingAs($scheduler)->put(route('admin.staff.update', $scheduler), [
            'name' => $scheduler->name, 'email' => $scheduler->email, 'role' => 'admin', 'is_active' => 1,
        ])->assertForbidden();

        $this->assertFalse($scheduler->fresh()->isAdmin());
    }

    public function test_profile_update_cannot_change_role_or_status(): void
    {
        $patient = $this->patient();

        $this->actingAs($patient)->put('/user/profile-information', [
            'name' => 'New Name',
            'email' => $patient->email,
            'phone' => '0700 111222',
            'date_of_birth' => '1985-01-01',
            'is_active' => 0,
            'role' => 'admin',
            'roles' => ['admin'],
        ])->assertSessionHasNoErrors();

        $patient->refresh();
        $this->assertSame('New Name', $patient->name);
        $this->assertTrue($patient->is_active);
        $this->assertSame(['patient'], $patient->getRoleNames()->all());
    }

    public function test_extra_permission_grants_report_export_to_a_scheduler(): void
    {
        $scheduler = $this->scheduler();
        $scheduler->givePermissionTo(Abilities::REPORTS_EXPORT);

        $this->actingAs($scheduler)->get('/staff/reports/export')->assertOk();
    }
}

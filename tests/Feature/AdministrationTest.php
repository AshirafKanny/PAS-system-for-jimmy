<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Closure;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use App\Support\Abilities;
use App\Support\BookingRules;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->admin();
    }

    public function test_admin_can_create_a_service_and_add_opening_hours(): void
    {
        $this->actingAs($this->admin)->post(route('admin.services.store'), [
            'name' => 'Nutrition advice', 'description' => 'Diet planning', 'duration_minutes' => 20, 'capacity' => 2, 'is_active' => 1,
        ])->assertRedirect();

        $service = Service::where('name', 'Nutrition advice')->sole();
        $this->actingAs($this->admin)->post(route('admin.services.hours.store', $service), ['day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '12:00'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $service->availabilityWindows()->count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'service.created', 'subject_id' => $service->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'availability.added']);
    }

    public function test_overlapping_or_inverted_hours_are_rejected(): void
    {
        $service = $this->service(); // open daily 08:00–17:00

        $this->actingAs($this->admin)->post(route('admin.services.hours.store', $service), ['day_of_week' => 1, 'start_time' => '16:00', 'end_time' => '18:00'])
            ->assertSessionHasErrors('start_time');
        $this->actingAs($this->admin)->post(route('admin.services.hours.store', $service), ['day_of_week' => 1, 'start_time' => '19:00', 'end_time' => '18:00'])
            ->assertSessionHasErrors('end_time');
    }

    public function test_service_length_is_locked_while_upcoming_appointments_exist(): void
    {
        $service = $this->service();
        $patient = $this->patient();
        app(BookingService::class)->book($patient, $service, $this->at('2026-11-05 10:00'), null, $patient);

        $this->actingAs($this->admin)->put(route('admin.services.update', $service), [
            'name' => $service->name, 'duration_minutes' => 45, 'capacity' => 1, 'is_active' => 1,
        ])->assertSessionHasErrors('duration_minutes');

        $this->assertSame(30, $service->fresh()->duration_minutes);
    }

    public function test_closure_over_existing_bookings_requires_confirmation_and_keeps_them(): void
    {
        $service = $this->service();
        $patient = $this->patient();
        $appointment = app(BookingService::class)->book($patient, $service, $this->at('2026-11-05 10:00'), null, $patient);
        $input = ['start_date' => '2026-11-05', 'end_date' => '2026-11-05', 'all_day' => 1, 'reason' => 'Staff training'];

        $this->actingAs($this->admin)->post(route('admin.closures.store'), $input)->assertSessionHas('affected_ids', [$appointment->id]);
        $this->assertSame(0, Closure::count());

        $this->actingAs($this->admin)->post(route('admin.closures.store'), $input + ['confirm_affected' => 1])->assertRedirect(route('admin.closures.index'));

        $closure = Closure::sole();
        $this->assertSame('2026-11-05 00:00:00', $closure->starts_at->toDateTimeString());
        $this->assertSame('2026-11-06 00:00:00', $closure->ends_at->toDateTimeString());
        $this->assertTrue($appointment->fresh()->isActive(), 'Existing bookings are not silently cancelled');
    }

    public function test_partial_day_closure(): void
    {
        $this->actingAs($this->admin)->post(route('admin.closures.store'), [
            'start_date' => '2026-11-05', 'end_date' => '2026-11-05', 'all_day' => 0, 'start_time' => '13:00', 'end_time' => '15:00', 'reason' => 'Meeting',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-11-05 13:00:00', Closure::sole()->starts_at->toDateTimeString());
    }

    public function test_booking_rules_can_be_updated_and_are_audited(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'approval_mode' => 'auto', 'min_notice_hours' => 4, 'max_advance_days' => 30,
            'cancellation_cutoff_hours' => 12, 'reschedule_cutoff_hours' => 12, 'max_active_per_patient' => 2, 'reminder_hours_before' => 48,
        ])->assertSessionHasNoErrors();

        $rules = app(BookingRules::class);
        $this->assertFalse($rules->requiresApproval());
        $this->assertSame(4, $rules->get('min_notice_hours'));
        $log = AuditLog::where('event', 'settings.updated')->sole();
        $this->assertSame(['from' => 'manual', 'to' => 'auto'], $log->properties['approval_mode']);
    }

    public function test_invalid_booking_rules_are_rejected(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), [
            'approval_mode' => 'sometimes', 'min_notice_hours' => -1, 'max_advance_days' => 0,
            'cancellation_cutoff_hours' => 12, 'reschedule_cutoff_hours' => 12, 'max_active_per_patient' => 2, 'reminder_hours_before' => 48,
        ])->assertSessionHasErrors(['approval_mode', 'min_notice_hours', 'max_advance_days']);
    }

    public function test_admin_can_create_a_scheduler_with_an_extra_permission(): void
    {
        $this->actingAs($this->admin)->post(route('admin.staff.store'), [
            'name' => 'New Scheduler', 'email' => 'new.scheduler@example.test', 'role' => 'scheduler',
            'permissions' => [Abilities::REPORTS_EXPORT, Abilities::APPOINTMENTS_MANAGE],
            'is_active' => 1, 'password' => 'Initial123', 'password_confirmation' => 'Initial123',
        ])->assertRedirect(route('admin.staff.index'));

        $user = User::where('email', 'new.scheduler@example.test')->sole();
        $this->assertSame(['scheduler'], $user->getRoleNames()->all());
        $this->assertSame([Abilities::REPORTS_EXPORT], $user->getDirectPermissions()->pluck('name')->all());
        $this->assertTrue($user->can(Abilities::REPORTS_EXPORT));
        $this->assertFalse($user->can(Abilities::USERS_MANAGE));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_role_change_is_audited(): void
    {
        $scheduler = $this->scheduler();

        $this->actingAs($this->admin)->put(route('admin.staff.update', $scheduler), [
            'name' => $scheduler->name, 'email' => $scheduler->email, 'role' => 'admin', 'is_active' => 1,
        ])->assertRedirect();

        $this->assertTrue($scheduler->fresh()->isAdmin());
        $this->assertDatabaseHas('audit_logs', ['event' => 'staff.access_changed', 'subject_id' => $scheduler->id, 'user_id' => $this->admin->id]);
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $this->actingAs($this->admin)->put(route('admin.staff.update', $this->admin), [
            'name' => $this->admin->name, 'email' => $this->admin->email, 'role' => 'scheduler', 'is_active' => 0,
        ])->assertSessionHasErrors(['role', 'is_active']);

        $this->assertTrue($this->admin->fresh()->isAdmin());
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_staff_edit_page_does_not_open_patient_accounts(): void
    {
        $this->actingAs($this->admin)->get(route('admin.staff.edit', $this->patient()))->assertNotFound();
    }

    public function test_patient_account_can_be_deactivated(): void
    {
        $patient = $this->patient();

        $this->actingAs($this->admin)->patch(route('admin.patients.status', $patient), ['is_active' => 0])->assertSessionHas('success');

        $this->assertFalse($patient->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['event' => 'account.deactivated', 'subject_id' => $patient->id]);
    }

    public function test_audit_log_is_read_only(): void
    {
        $entry = AuditLog::create(['event' => 'test.event']);

        $this->expectException(\LogicException::class);
        $entry->update(['event' => 'changed']);
    }

    public function test_audit_log_has_no_write_routes(): void
    {
        $this->actingAs($this->admin)->delete('/admin/audit')->assertMethodNotAllowed();
        $this->actingAs($this->admin)->get(route('admin.audit.index', ['category' => 'auth']))->assertOk();
    }
}

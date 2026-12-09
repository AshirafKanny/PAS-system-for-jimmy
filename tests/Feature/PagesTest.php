<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Services\BookingService;
use Tests\TestCase;

class PagesTest extends TestCase
{
    public function test_public_pages_render(): void
    {
        $this->service(attributes: ['name' => 'General consultation']);

        foreach (['/', '/services', '/how-it-works', '/about', '/contact', '/privacy', '/terms', '/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertOk()->assertSee(config('app.name'))->assertDontSee('prototype');
        }

        $this->get('/services')->assertSee('General consultation');
    }

    public function test_facility_details_appear_on_public_pages(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.facility.update'), [
                'facility_name' => 'Riverside Health Centre',
                'facility_phone' => '+256 700 000 111',
                'facility_email' => 'bookings@example.org',
                'facility_address' => 'Plot 1, Example Road',
                'facility_reception_hours' => 'Monday to Friday 08:00–17:00',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        auth()->logout();

        $this->get('/contact')->assertOk()
            ->assertSee('Riverside Health Centre')
            ->assertSee('tel:+256700000111', false)
            ->assertSee('bookings@example.org')
            ->assertSee('Monday to Friday 08:00–17:00');

        $this->get('/')->assertSee('Riverside Health Centre');
        $this->assertDatabaseHas('audit_logs', ['event' => 'facility.updated']);
    }

    public function test_contact_page_hides_missing_details(): void
    {
        $this->get('/contact')->assertOk()->assertDontSee('Not yet confirmed')->assertDontSee('Telephone');
    }

    public function test_only_settings_managers_can_edit_facility_details(): void
    {
        $this->actingAs($this->scheduler())->get(route('admin.facility.edit'))->assertForbidden();
        $this->actingAs($this->patient())->put(route('admin.facility.update'), ['facility_name' => 'X'])->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.facility.edit'))->assertOk();
    }

    public function test_facility_details_are_validated(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.facility.update'), ['facility_name' => '', 'facility_phone' => 'call me', 'facility_email' => 'nope'])
            ->assertSessionHasErrors(['facility_name', 'facility_phone', 'facility_email']);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_user_input_is_escaped_in_pages(): void
    {
        $patient = $this->patient(['name' => '<script>alert(1)</script>']);
        $appointment = app(BookingService::class)->book($patient, $this->service(), $this->at('2026-11-05 10:00'), '<img src=x onerror=alert(1)>', $patient);

        $this->actingAs($this->scheduler())->get(route('staff.appointments.show', $appointment))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<img src=x', false);
    }

    public function test_search_input_is_treated_as_text(): void
    {
        $this->actingAs($this->scheduler())
            ->get(route('staff.appointments.index', ['q' => "' OR 1=1 --"]))
            ->assertOk()
            ->assertSee('No appointments match these filters');
    }

    public function test_staff_and_admin_pages_render_with_data(): void
    {
        $patient = $this->patient();
        app(BookingService::class)->book($patient, $this->service(), $this->at('2026-11-02 10:00'), null, $patient);
        $admin = $this->admin();

        foreach (['day', 'week'] as $view) {
            $this->actingAs($admin)->get(route('staff.schedule', ['view' => $view, 'date' => '2026-11-02']))->assertOk()->assertSee($patient->name);
        }
        $this->actingAs($admin)->get(route('staff.schedule', ['view' => 'month', 'date' => '2026-11-02']))
            ->assertOk()
            ->assertSee('1 appointment')
            ->assertSee(route('staff.schedule', ['view' => 'day', 'date' => '2026-11-02']))
            ->assertSee(route('staff.schedule', ['date' => '2026-12-02', 'view' => 'month']));
        $this->actingAs($admin)->get(route('staff.dashboard'))->assertOk()->assertSee('Requests awaiting review');
        $this->actingAs($admin)->get(route('admin.services.hours', Service::first()))->assertOk();
        $this->actingAs($admin)->get(route('admin.services.edit', Service::first()))->assertOk()->assertSee('Locked while 1 upcoming');
        $this->actingAs($patient)->get(route('account'))->assertOk()->assertSee('Date of birth');
    }

    public function test_unknown_pages_show_the_custom_error_page(): void
    {
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found');
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sarah Namubiru',
            'email' => 'sarah@example.test',
            'phone' => '0772 123456',
            'date_of_birth' => '1990-05-14',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'privacy_consent' => '1',
        ], $overrides);
    }

    public function test_registration_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create a patient account');
    }

    public function test_patient_can_register(): void
    {
        Notification::fake();

        $this->post('/register', $this->payload())->assertRedirect('/dashboard');

        $user = User::where('email', 'sarah@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isPatient());
        $this->assertFalse($user->isStaff());
        $this->assertSame('1990-05-14', $user->patientProfile->date_of_birth->toDateString());
        $this->assertNotSame('Secret123', $user->password);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.registered', 'user_id' => $user->id]);
    }

    public function test_public_registration_cannot_grant_a_role_or_status(): void
    {
        $this->post('/register', $this->payload(['role' => 'admin', 'is_active' => 0, 'email_verified_at' => now()]));

        $user = User::where('email', 'sarah@example.test')->firstOrFail();
        $this->assertSame(['patient'], $user->getRoleNames()->all());
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
    }

    public function test_registration_requires_valid_input(): void
    {
        $this->post('/register', $this->payload([
            'name' => '',
            'email' => 'not-an-email',
            'phone' => 'abc',
            'date_of_birth' => '2999-01-01',
            'password' => 'short',
            'privacy_consent' => null,
        ]))->assertSessionHasErrors(['name', 'email', 'phone', 'date_of_birth', 'password', 'privacy_consent']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_must_be_unique(): void
    {
        $this->patient(['email' => 'sarah@example.test']);

        $this->post('/register', $this->payload())->assertSessionHasErrors('email');
    }

    public function test_unverified_patient_cannot_book(): void
    {
        $patient = User::factory()->unverified()->patient()->create();

        $this->actingAs($patient)->get('/book')->assertRedirect('/email/verify');
    }
}

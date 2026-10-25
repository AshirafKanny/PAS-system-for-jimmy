<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_users_are_sent_to_the_dashboard_for_their_role(): void
    {
        $cases = [
            [$this->patient(), 'patient.dashboard'],
            [$this->scheduler(), 'staff.dashboard'],
            [$this->admin(), 'admin.dashboard'],
        ];

        foreach ($cases as [$user, $route]) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
            $this->get('/dashboard')->assertRedirect(route($route));
            $this->get(route($route))->assertOk();
            $this->post('/logout');
        }
    }

    public function test_login_records_audit_entry_and_last_login(): void
    {
        $user = $this->patient();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_wrong_password_is_rejected_and_logged_without_the_password(): void
    {
        $user = $this->patient();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');

        $this->assertGuest();
        $log = AuditLog::where('event', 'auth.failed')->firstOrFail();
        $this->assertSame(['email' => $user->email], $log->properties);
        $this->assertStringNotContainsString('wrong-password', json_encode($log->getAttributes()));
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->patient()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This account has been deactivated. Please contact the facility.']);

        $this->assertGuest();
    }

    public function test_deactivated_user_is_signed_out_on_next_request(): void
    {
        $user = $this->patient();
        $this->actingAs($user)->get('/my')->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get('/my')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = $this->patient();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs($this->patient())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login_from_protected_pages(): void
    {
        foreach (['/dashboard', '/my', '/book', '/my/appointments', '/staff', '/staff/appointments', '/admin', '/admin/services', '/account', '/notifications'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_password_reset_link_response_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = $this->patient();

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.test']);

        $known->assertRedirect('/forgot-password')->assertSessionHasNoErrors();
        $unknown->assertRedirect('/forgot-password')->assertSessionHasNoErrors();
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = $this->patient();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecret456',
            'password_confirmation' => 'NewSecret456',
        ])->assertRedirect('/login')->assertSessionHasNoErrors();

        $this->post('/login', ['email' => $user->email, 'password' => 'NewSecret456'])->assertRedirect('/dashboard');
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $user = $this->patient();

        $this->post('/reset-password', [
            'token' => 'invalid',
            'email' => $user->email,
            'password' => 'NewSecret456',
            'password_confirmation' => 'NewSecret456',
        ])->assertSessionHasErrors('email');
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = $this->patient();

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'wrong',
            'password' => 'NewSecret456',
            'password_confirmation' => 'NewSecret456',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->actingAs($user)->put('/user/password', [
            'current_password' => 'password',
            'password' => 'NewSecret456',
            'password_confirmation' => 'NewSecret456',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewSecret456', $user->fresh()->password));
    }
}

<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Events\Dispatcher;

class RecordAuthenticationActivity
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function onLogin(Login $event): void
    {
        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        $this->audit->log('auth.login', $event->user, actor: $event->user);
    }

    public function onFailed(Failed $event): void
    {
        // Only the attempted email is kept; the password is never logged.
        $this->audit->log('auth.failed', $event->user, ['email' => $event->credentials['email'] ?? null], actor: null);
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->audit->log('auth.logout', $event->user, actor: $event->user);
        }
    }

    public function onRegistered(Registered $event): void
    {
        $this->audit->log('auth.registered', $event->user, actor: $event->user);
    }

    public function onVerified(Verified $event): void
    {
        $this->audit->log('auth.email_verified', $event->user, actor: $event->user);
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        $this->audit->log('auth.password_reset', $event->user, actor: $event->user);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Failed::class => 'onFailed',
            Logout::class => 'onLogout',
            Registered::class => 'onRegistered',
            Verified::class => 'onVerified',
            PasswordReset::class => 'onPasswordReset',
        ];
    }
}

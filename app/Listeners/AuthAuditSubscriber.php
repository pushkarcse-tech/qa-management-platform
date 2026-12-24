<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;

class AuthAuditSubscriber
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handleLogin(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        $this->auditLogger->log(
            action: 'auth.login',
            subject: $user,
            newValues: ['guard' => $event->guard],
            actor: $user,
        );
    }

    public function handleFailed(Failed $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;
        $email = isset($event->credentials['email']) && is_string($event->credentials['email'])
            ? strtolower(trim($event->credentials['email']))
            : null;

        $this->auditLogger->log(
            action: 'auth.login_failed',
            subject: $user,
            newValues: [
                'guard' => $event->guard,
                'email' => $email,
            ],
            actor: null,
        );
    }

    public function handleLogout(Logout $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;

        $this->auditLogger->log(
            action: 'auth.logout',
            subject: $user,
            newValues: ['guard' => $event->guard],
            actor: $user,
        );
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $this->auditLogger->log(
            action: 'auth.password_reset',
            subject: $user,
            actor: $user,
        );
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            Failed::class => 'handleFailed',
            Logout::class => 'handleLogout',
            PasswordReset::class => 'handlePasswordReset',
        ];
    }
}

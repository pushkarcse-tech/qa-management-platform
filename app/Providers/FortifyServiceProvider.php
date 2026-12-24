<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(static fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(static fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(static fn (Request $request) => view('auth.reset-password', ['request' => $request]));

        Fortify::authenticateUsing(static function (Request $request): ?User {
            $email = strtolower(trim((string) $request->input(Fortify::username(), '')));
            $password = (string) $request->input('password', '');

            if ($email === '' || $password === '') {
                return null;
            }

            /** @var User|null $user */
            $user = User::query()->where('email', $email)->first();

            if ($user === null || ! Hash::check($password, $user->password)) {
                return null;
            }

            if (! $user->is_active) {
                app(AuditLogger::class)->log(
                    action: 'auth.login_blocked_inactive',
                    subject: $user,
                    newValues: ['email' => $email],
                    actor: null,
                    request: $request,
                );

                return null;
            }

            return $user;
        });

        RateLimiter::for('login', static function (Request $request): Limit {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });
    }
}

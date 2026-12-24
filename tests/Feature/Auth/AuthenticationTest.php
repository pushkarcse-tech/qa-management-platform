<?php

namespace Tests\Feature\Auth;

use App\Actions\Users\DeactivateUser;
use App\Enums\DefaultRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Authorization\PermissionScopeService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_public_registration_and_two_factor_routes_are_disabled(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('two-factor.login'));
        $this->assertFalse(Route::has('two-factor.enable'));
        $this->assertFalse(Route::has('passkeys.login'));

        $this->get('/register')->assertNotFound();
    }

    public function test_idle_session_timeout_defaults_to_120_minutes(): void
    {
        $this->assertSame(120, config('session.lifetime'));
    }

    public function test_active_user_can_log_in_and_login_is_audited(): void
    {
        $user = User::factory()->create([
            'email' => 'dev@example.com',
            'password' => Hash::make('StrongPass1234'),
            'is_active' => true,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'dev@example.com',
            'password' => 'StrongPass1234',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login',
            'actor_id' => $user->id,
            'subject_id' => $user->id,
        ]);
    }

    public function test_failed_login_is_audited_without_password(): void
    {
        User::factory()->create([
            'email' => 'qa@example.com',
            'password' => Hash::make('StrongPass1234'),
        ]);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'qa@example.com',
            'password' => 'WrongPassword99',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $log = AuditLog::query()->where('action', 'auth.login_failed')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('WrongPassword99', json_encode($log->toArray()));
    }

    public function test_inactive_user_cannot_log_in_even_with_correct_password(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'former@example.com',
            'password' => Hash::make('StrongPass1234'),
        ]);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'former@example.com',
            'password' => 'StrongPass1234',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login_blocked_inactive',
            'subject_id' => $user->id,
        ]);
    }

    public function test_deactivated_user_is_logged_out_mid_session(): void
    {
        $admin = User::factory()->create();
        app(PermissionScopeService::class)->syncGlobalRoles($admin, [DefaultRole::SUPER_ADMIN->value]);

        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->get(route('home'))->assertOk();

        app(DeactivateUser::class)->handle($admin, $user);

        $response = $this->actingAs($user->fresh())->get(route('home'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deactivated',
            'actor_id' => $admin->id,
            'subject_id' => $user->id,
        ]);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => 'throttle@example.com',
                'password' => 'WrongPassword99',
            ])->assertStatus(302);
        }

        $this->post(route('login'), [
            'email' => 'throttle@example.com',
            'password' => 'WrongPassword99',
        ])->assertStatus(429);
    }

    public function test_password_reset_enforces_12_char_minimum_and_audits(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => Hash::make('OldStrongPass12'),
        ]);

        $token = PasswordBroker::createToken($user);

        $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => 'reset@example.com',
                'password' => 'Short1A',
                'password_confirmation' => 'Short1A',
            ])
            ->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'NewStrongPass99',
            'password_confirmation' => 'NewStrongPass99',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewStrongPass99', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.password_reset',
            'subject_id' => $user->id,
        ]);
    }

    public function test_password_reset_rotates_remember_token_and_inactive_users_are_blocked_on_fortify_routes(): void
    {
        $user = User::factory()->create([
            'email' => 'rotate@example.com',
            'password' => Hash::make('OldStrongPass12'),
            'remember_token' => 'old-remember-token-value',
        ]);

        $token = PasswordBroker::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'rotate@example.com',
            'password' => 'NewStrongPass99',
            'password_confirmation' => 'NewStrongPass99',
        ])->assertRedirect(route('login'));

        $this->assertNotSame('old-remember-token-value', $user->fresh()->remember_token);

        $user->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();

        $this->actingAs($user->fresh())
            ->put(route('user-profile-information.update'), ['name' => 'Tampered', 'email' => 'rotate@example.com'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_model_protects_sensitive_fields_from_mass_assignment(): void
    {
        $user = new User;
        $user->fill([
            'name' => 'Safe Name',
            'email' => 'safe@example.com',
            'password' => 'StrongPass1234',
            'is_active' => false,
            'email_verified_at' => now(),
            'reporting_manager_id' => 999,
        ]);

        $this->assertNull($user->is_active);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->reporting_manager_id);
    }
}

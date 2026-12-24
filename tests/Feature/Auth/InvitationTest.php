<?php

namespace Tests\Feature\Auth;

use App\Actions\Users\AcceptInvitation;
use App\Actions\Users\InviteUser;
use App\Actions\Users\RevokeInvitation;
use App\Enums\DefaultRole;
use App\Livewire\Admin\UserManager;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\UserInvitationNotification;
use App\Services\Authorization\PermissionScopeService;
use App\Support\Permission\ProjectScopeResolver;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create(['is_active' => true]);
        app(PermissionScopeService::class)->syncGlobalRoles($this->admin, [DefaultRole::SUPER_ADMIN->value]);
    }

    public function test_non_admin_cannot_access_invitation_management(): void
    {
        $regularUser = User::factory()->create(['is_active' => true]);

        $this->actingAs($regularUser)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        Livewire::actingAs($regularUser)
            ->test(UserManager::class)
            ->assertForbidden();
    }

    public function test_admin_can_invite_user_with_hashed_72h_token_and_no_token_in_audit_log(): void
    {
        Notification::fake();

        $invitation = app(InviteUser::class)->handle(
            inviter: $this->admin,
            email: 'NewUser@Example.com',
        );

        $this->assertSame('newuser@example.com', $invitation->email);
        $this->assertSame(64, strlen($invitation->token_hash));
        $this->assertTrue($invitation->expires_at->between(now()->addHours(71), now()->addHours(73)));
        $this->assertTrue($invitation->isUsable());

        $plainToken = null;

        Notification::assertSentOnDemand(
            UserInvitationNotification::class,
            function (UserInvitationNotification $notification, array $channels, object $notifiable) use (&$plainToken, $invitation): bool {
                $mail = $notification->toMail($notifiable);
                $plainToken = basename((string) parse_url($mail->actionUrl, PHP_URL_PATH));

                return $notifiable->routes['mail'] === $invitation->email
                    && in_array('mail', $channels, true)
                    && hash('sha256', $plainToken) === $invitation->token_hash;
            }
        );

        $this->assertNotNull($plainToken);

        $audit = AuditLog::query()->where('action', 'user.invited')->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString($plainToken, json_encode($audit->toArray()));
        $this->assertStringNotContainsString($invitation->token_hash, json_encode($audit->toArray()));
    }

    public function test_accepting_valid_invitation_verifies_email_and_is_single_use(): void
    {
        Notification::fake();
        $plainToken = null;

        $superAdminRole = Role::query()
            ->where('name', DefaultRole::SUPER_ADMIN->value)
            ->where('project_id', ProjectScopeResolver::GLOBAL_SCOPE_ID)
            ->firstOrFail();

        $invitation = app(InviteUser::class)->handle($this->admin, 'invitee@example.com', [$superAdminRole->id]);

        Notification::assertSentOnDemand(
            UserInvitationNotification::class,
            function (UserInvitationNotification $notification, array $channels, object $notifiable) use (&$plainToken): bool {
                $plainToken = basename((string) parse_url($notification->toMail($notifiable)->actionUrl, PHP_URL_PATH));

                return true;
            }
        );

        $this->get(route('invitations.accept.show', ['token' => $plainToken]))
            ->assertOk()
            ->assertSee('invitee@example.com');

        // Weak password (< 12 chars) rejected
        $this->from(route('invitations.accept.show', ['token' => $plainToken]))
            ->post(route('invitations.accept.store', ['token' => $plainToken]), [
                'name' => 'Invited Admin',
                'password' => 'Short1A',
                'password_confirmation' => 'Short1A',
            ])
            ->assertSessionHasErrors('password');

        $this->post(route('invitations.accept.store', ['token' => $plainToken]), [
            'name' => 'Invited Admin',
            'password' => 'ValidPass12345',
            'password_confirmation' => 'ValidPass12345',
        ])->assertRedirect(route('home'));

        $created = User::query()->where('email', 'invitee@example.com')->firstOrFail();
        $this->assertNotNull($created->email_verified_at);
        $this->assertTrue($created->is_active);
        $this->assertAuthenticatedAs($created);
        $this->assertTrue(app(PermissionScopeService::class)->hasRoleInGlobalScope($created, DefaultRole::SUPER_ADMIN->value));

        $invitation->refresh();
        $this->assertTrue($invitation->isAccepted());
        $this->assertSame($created->id, $invitation->accepted_user_id);

        // Reuse must fail
        auth()->logout();
        $this->get(route('invitations.accept.show', ['token' => $plainToken]))->assertStatus(410);
        $this->expectException(ValidationException::class);
        app(AcceptInvitation::class)->handle($plainToken, 'Reuse Attempt', 'ValidPass12345', 'ValidPass12345');
    }

    public function test_expired_invalid_and_revoked_invitations_are_rejected(): void
    {
        Notification::fake();

        $expiredToken = str_repeat('a', 64);
        UserInvitation::query()->create([
            'email' => 'expired@example.com',
            'token_hash' => hash('sha256', $expiredToken),
            'invited_by' => $this->admin->id,
            'role_ids_json' => [],
            'expires_at' => now()->subMinute(),
        ]);

        $this->get(route('invitations.accept.show', ['token' => $expiredToken]))->assertStatus(410);

        $this->get(route('invitations.accept.show', ['token' => str_repeat('z', 64)]))->assertStatus(410);

        $revokedPlain = null;
        $revokedInvite = app(InviteUser::class)->handle($this->admin, 'revoked@example.com');
        Notification::assertSentOnDemand(
            UserInvitationNotification::class,
            function (UserInvitationNotification $notification, array $channels, object $notifiable) use (&$revokedPlain): bool {
                $revokedPlain = basename((string) parse_url($notification->toMail($notifiable)->actionUrl, PHP_URL_PATH));

                return true;
            }
        );

        app(RevokeInvitation::class)->handle($this->admin, $revokedInvite);
        $this->get(route('invitations.accept.show', ['token' => $revokedPlain]))->assertStatus(410);
    }

    public function test_invitation_rejects_project_template_roles_and_existing_emails(): void
    {
        Notification::fake();

        $qaManagerRole = Role::query()->where('name', DefaultRole::QA_MANAGER->value)->whereNull('project_id')->firstOrFail();

        try {
            app(InviteUser::class)->handle($this->admin, 'someone@example.com', [$qaManagerRole->id]);
            $this->fail('Expected ValidationException when inviting with a project-template role.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('role_ids', $e->errors());
        }

        $this->expectException(ValidationException::class);
        app(InviteUser::class)->handle($this->admin, $this->admin->email);
    }

    public function test_reinviting_same_email_revokes_previous_pending_invitation(): void
    {
        Notification::fake();

        $first = app(InviteUser::class)->handle($this->admin, 'repeat@example.com');
        $second = app(InviteUser::class)->handle($this->admin, 'repeat@example.com');

        $this->assertTrue($first->fresh()->isRevoked());
        $this->assertTrue($second->fresh()->isUsable());
    }
}

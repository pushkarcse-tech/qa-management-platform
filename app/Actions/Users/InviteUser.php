<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\UserInvitationNotification;
use App\Services\AuditLogger;
use App\Support\Permission\ProjectScopeResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

final class InviteUser
{
    public const int INVITATION_TTL_HOURS = 72;

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<int>  $globalRoleIds
     */
    public function handle(User $inviter, string $email, array $globalRoleIds = []): UserInvitation
    {
        $normalizedEmail = strtolower(trim($email));

        if (User::query()->where('email', $normalizedEmail)->exists()) {
            throw ValidationException::withMessages([
                'email' => __('A user with this email address already exists.'),
            ]);
        }

        $roleIds = array_values(array_unique(array_map('intval', $globalRoleIds)));

        if ($roleIds !== []) {
            $validRoles = Role::query()
                ->whereIn('id', $roleIds)
                ->where('guard_name', 'web')
                ->where('project_id', ProjectScopeResolver::GLOBAL_SCOPE_ID)
                ->pluck('id')
                ->all();

            if (count($validRoles) !== count($roleIds)) {
                throw ValidationException::withMessages([
                    'role_ids' => __('Invitations may only assign valid global roles. Assign project roles per project.'),
                ]);
            }
        }

        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = now()->addHours(self::INVITATION_TTL_HOURS);

        $invitation = DB::transaction(function () use ($inviter, $normalizedEmail, $tokenHash, $roleIds, $expiresAt): UserInvitation {
            // Revoke any previous pending invitations for the same email so only one link is live.
            UserInvitation::query()
                ->where('email', $normalizedEmail)
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'revoked_by' => $inviter->getKey(),
                ]);

            $invitation = UserInvitation::query()->create([
                'email' => $normalizedEmail,
                'token_hash' => $tokenHash,
                'invited_by' => $inviter->getKey(),
                'role_ids_json' => $roleIds,
                'project_assignments_json' => null,
                'expires_at' => $expiresAt,
            ]);

            $this->auditLogger->log(
                action: 'user.invited',
                subject: $invitation,
                newValues: [
                    'email' => $normalizedEmail,
                    'role_ids' => $roleIds,
                    'expires_at' => $expiresAt->toIso8601String(),
                ],
                actor: $inviter,
            );

            return $invitation;
        });

        $acceptUrl = route('invitations.accept.show', ['token' => $plainToken]);

        Notification::route('mail', $normalizedEmail)->notify(
            new UserInvitationNotification(
                acceptUrl: $acceptUrl,
                inviterName: $inviter->name,
                expiresAt: $expiresAt,
            )
        );

        return $invitation;
    }
}

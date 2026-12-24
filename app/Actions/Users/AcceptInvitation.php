<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final class AcceptInvitation
{
    public function __construct(
        private readonly PermissionScopeService $scopeService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(string $plainToken, string $name, string $password, string $passwordConfirmation): User
    {
        Validator::make([
            'name' => $name,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ])->validate();

        $tokenHash = hash('sha256', $plainToken);

        return DB::transaction(function () use ($tokenHash, $name, $password): User {
            /** @var UserInvitation|null $invitation */
            $invitation = UserInvitation::query()
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($invitation === null || ! $invitation->isUsable()) {
                throw ValidationException::withMessages([
                    'token' => __('This invitation link is invalid, expired, or has already been used.'),
                ]);
            }

            if (User::query()->where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages([
                    'token' => __('An account with this email address already exists.'),
                ]);
            }

            $user = new User;
            $user->forceFill([
                'name' => trim($name),
                'email' => $invitation->email,
                'password' => $password,
                'email_verified_at' => now(),
                'is_active' => true,
            ])->save();

            /** @var list<int> $roleIds */
            $roleIds = array_values(array_map('intval', $invitation->role_ids_json ?? []));
            if ($roleIds !== []) {
                $this->scopeService->syncGlobalRoles($user, $roleIds);
            }

            $invitation->forceFill([
                'accepted_at' => now(),
                'accepted_user_id' => $user->getKey(),
            ])->save();

            $this->auditLogger->log(
                action: 'user.invitation_accepted',
                subject: $user,
                newValues: [
                    'invitation_id' => $invitation->getKey(),
                    'email' => $user->email,
                    'role_ids' => $roleIds,
                    'email_verified' => true,
                ],
                actor: $user,
            );

            return $user;
        });
    }
}

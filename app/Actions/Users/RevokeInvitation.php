<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RevokeInvitation
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, UserInvitation $invitation): UserInvitation
    {
        return DB::transaction(function () use ($actor, $invitation): UserInvitation {
            /** @var UserInvitation $locked */
            $locked = UserInvitation::query()
                ->whereKey($invitation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isAccepted()) {
                throw ValidationException::withMessages([
                    'invitation' => __('Accepted invitations cannot be revoked.'),
                ]);
            }

            if ($locked->isRevoked()) {
                return $locked;
            }

            $locked->forceFill([
                'revoked_at' => now(),
                'revoked_by' => $actor->getKey(),
            ])->save();

            $this->auditLogger->log(
                action: 'user.invitation_revoked',
                subject: $locked,
                newValues: ['email' => $locked->email],
                actor: $actor,
            );

            return $locked;
        });
    }
}

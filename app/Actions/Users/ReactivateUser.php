<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

final class ReactivateUser
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $oldActive = (bool) $locked->is_active;

            if ($oldActive) {
                return $locked;
            }

            $locked->forceFill([
                'is_active' => true,
                'deactivated_at' => null,
            ])->save();

            $this->auditLogger->log(
                action: 'user.reactivated',
                subject: $locked,
                oldValues: ['is_active' => $oldActive],
                newValues: ['is_active' => true],
                actor: $actor,
            );

            return $locked;
        });
    }
}

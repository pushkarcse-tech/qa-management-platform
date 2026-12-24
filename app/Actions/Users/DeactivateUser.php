<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class DeactivateUser
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(User $actor, User $target): User
    {
        if ($actor->is($target)) {
            throw ValidationException::withMessages([
                'user' => __('You cannot deactivate your own account.'),
            ]);
        }

        return DB::transaction(function () use ($actor, $target): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $oldActive = (bool) $locked->is_active;

            if (! $oldActive) {
                return $locked;
            }

            $locked->forceFill([
                'is_active' => false,
                'deactivated_at' => now(),
                'remember_token' => Str::random(60),
            ])->save();

            // Immediately revoke active database sessions.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $locked->getKey())
                    ->delete();
            }

            $this->auditLogger->log(
                action: 'user.deactivated',
                subject: $locked,
                oldValues: ['is_active' => $oldActive],
                newValues: ['is_active' => false],
                actor: $actor,
            );

            return $locked;
        });
    }
}
